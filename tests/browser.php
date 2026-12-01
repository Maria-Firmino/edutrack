<?php
declare(strict_types=1);
// Chrome instalado, iniciado com perfil descartável e remote-debugging-port=9222.
// Nenhuma biblioteca adicional é necessária. WebSocket limitado ao protocolo CDP local.
if (PHP_SAPI !== 'cli') exit;
$discovery=curl_init('http://127.0.0.1:9222/json');
curl_setopt_array($discovery,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10]);
$targetJson=curl_exec($discovery);
if($targetJson===false)throw new RuntimeException(curl_error($discovery));
curl_close($discovery);
$targets=json_decode($targetJson,true,512,JSON_THROW_ON_ERROR);
echo "Chrome encontrado.\n";
$target=array_values(array_filter($targets,fn($t)=>$t['type']==='page'))[0];
$parts=parse_url($target['webSocketDebuggerUrl']);
$socket=stream_socket_client('tcp://127.0.0.1:9222',$errno,$error,10);
stream_set_timeout($socket,15);
$key=base64_encode(random_bytes(16));
fwrite($socket,"GET {$parts['path']} HTTP/1.1\r\nHost: 127.0.0.1:9222\r\nUpgrade: websocket\r\nConnection: Upgrade\r\nSec-WebSocket-Key: $key\r\nSec-WebSocket-Version: 13\r\n\r\n");
$handshake='';while(!str_ends_with($handshake,"\r\n\r\n")){ $byte=fread($socket,1); if($byte===false || $byte==='')throw new RuntimeException('Falha no handshake CDP');$handshake.=$byte; }
if(!preg_match('/^HTTP\/1\.[01] 101 /',$handshake))throw new RuntimeException('WebSocket indisponível: '.strtok($handshake,"\r\n"));
echo "Chrome CDP conectado.\n";
$sequence=0;$consoleErrors=[];$failures=0;$checks=0;
function readBytes(int $length): string { global $socket;$result='';while(strlen($result)<$length){$chunk=fread($socket,$length-strlen($result));if($chunk===false || $chunk==='')throw new RuntimeException('WebSocket encerrado ou expirado');$result.=$chunk;}return $result; }
function cdp(string $method,array $params=[]): array {
    global $socket,$sequence,$consoleErrors;
    $id=++$sequence;$payload=json_encode(['id'=>$id,'method'=>$method,'params'=>(object)$params],JSON_THROW_ON_ERROR);
    $length=strlen($payload);$header=chr(0x81);
    if($length<126)$header.=chr(0x80|$length);elseif($length<65536)$header.=chr(0x80|126).pack('n',$length);else $header.=chr(0x80|127).pack('NN',0,$length);
    $mask=random_bytes(4);$masked='';for($i=0;$i<$length;$i++)$masked.=$payload[$i]^$mask[$i%4];
    fwrite($socket,$header.$mask.$masked);
    while(true){
        $head=readBytes(2);$length=ord($head[1])&127;
        if($length===126)$length=unpack('n',readBytes(2))[1];elseif($length===127){$n=unpack('N2',readBytes(8));$length=$n[2];}
        $message=json_decode(readBytes($length),true,512,JSON_THROW_ON_ERROR);
        if(($message['method']??'')==='Runtime.exceptionThrown')$consoleErrors[]=$message['params']['exceptionDetails']['text'];
        if(($message['method']??'')==='Log.entryAdded' && ($message['params']['entry']['level']??'')==='error')$consoleErrors[]=$message['params']['entry']['text'];
        if(($message['id']??0)===$id){if(isset($message['error']))throw new RuntimeException(json_encode($message['error']));return $message['result']??[];}
    }
}
function js(string $expression): mixed {
    $r=cdp('Runtime.evaluate',['expression'=>$expression,'returnByValue'=>true,'awaitPromise'=>true]);
    if(isset($r['exceptionDetails']))throw new RuntimeException($r['exceptionDetails']['exception']['description']??$r['exceptionDetails']['text']);
    return $r['result']['value']??null;
}
function until(string $expression): void {
    for($i=0;$i<100;$i++){try{if(js($expression))return;}catch(Throwable $e){}usleep(100000);}throw new RuntimeException('Tempo esgotado: '.$expression);
}
function verify(bool $condition,string $message): void { global $failures,$checks;$checks++;if(!$condition)$failures++;echo ($condition?'PASS ':'FAIL ').$message."\n"; }
function screenshot(string $name): void {
    until("!document.querySelector('#feedback')?.textContent");
    $directory=__DIR__.'/../docs/screenshots';if(!is_dir($directory))mkdir($directory,0775,true);
    $r=cdp('Page.captureScreenshot',['format'=>'png','captureBeyondViewport'=>false]);
    file_put_contents($directory.'/'.$name.'.png',base64_decode($r['data']));
}
function navigate(string $url,string $ready): void { cdp('Page.navigate',['url'=>$url]);until($ready); }
function click(string $selector): void { js('document.querySelector('.json_encode($selector).').click()'); }
if (($argv[1]??'')==='--inspect') { echo json_encode(js("({feedback:document.querySelector('#feedback')?.textContent,confirm:document.querySelector('#confirm-modal')?.className,confirmText:document.querySelector('#confirm-message')?.textContent,url:location.href,error:document.querySelector('#editor-error')?.textContent,fields:Array.from(document.querySelectorAll('#editor-form input')).map(e=>({name:e.name,value:e.value,valid:e.checkValidity()})),modal:document.querySelector('#editor-modal')?.className,body:document.querySelector('#content')?.innerText.slice(-1200)})"),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);fclose($socket);exit; }
if (($argv[1]??'')==='--redesign') { require __DIR__.'/redesign.php'; exit; }
try {
    cdp('Page.enable');cdp('Runtime.enable');cdp('Log.enable');cdp('Network.clearBrowserCookies');
    cdp('Emulation.setDeviceMetricsOverride',['width'=>1440,'height'=>1000,'deviceScaleFactor'=>1,'mobile'=>false]);
    navigate('http://127.0.0.1:8080/',"document.readyState === 'complete' && !!window.jQuery");
    verify(js("document.querySelector('h1').textContent.includes('Gerenciamento acadêmico')"),'Página institucional renderiza');screenshot('institucional');
    verify(js("Array.from(document.querySelectorAll('a')).every(a=>!!a.getAttribute('href'))"),'Links institucionais possuem destino');
    navigate('http://127.0.0.1:8080/login.php',"document.readyState === 'complete' && !!window.jQuery");screenshot('login');
    click('#fill-demo');verify(js("document.querySelector('#email').value === 'professor@edutrack.test'"),'Preenchimento da demonstração');
    click('#auth-form [type=submit]');until("location.pathname === '/dashboard.php' && !!document.querySelector('.stats-grid')");
    verify(js("document.querySelector('.stat-card strong').textContent === '84'"),'Login via formulário Ajax e indicadores reais');
    screenshot('dashboard');
    foreach(['students'=>'estudantes','classes'=>'turmas','assessments'=>'avaliacoes','results'=>'resultados','profile'=>'perfil'] as $route=>$name){
        js('location.hash='.json_encode($route));until("document.querySelector('#content').getAttribute('aria-busy') === 'false' && document.querySelector('h1')?.textContent === ".json_encode(['students'=>'Estudantes','classes'=>'Turmas','assessments'=>'Avaliações','results'=>'Resultados','profile'=>'Seu perfil'][$route]));
        if($route==='results')until("document.querySelector('#results-content').getAttribute('aria-busy') === 'false'");
        verify(js("!document.querySelector('.form-message:not(:empty)')"),'Navegação '.$name.' sem erro visível');screenshot($name);
        verify(js("document.documentElement.scrollWidth <= innerWidth"),'Sem transbordamento horizontal em '.$name);
    }
    js("location.hash='students'");until("!!document.querySelector('#search') && !!document.querySelector('#list table')");
    js("document.querySelector('#search').value='ET0001';document.querySelector('#search').dispatchEvent(new Event('input',{bubbles:true}))");
    verify(js("document.querySelectorAll('#list tbody tr').length === 1"),'Pesquisa de estudantes funciona');
    js("location.hash='classes'");until("!!document.querySelector('[data-create=classes]') && !!document.querySelector('.class-grid')");
    click('[data-create=classes]');until("document.querySelector('#editor-modal').classList.contains('show')");
    js("document.querySelector('#field-name').value='Turma Navegador \" <img src=x>';document.querySelector('#field-subject').value='Teste de interface';document.querySelector('#field-period').value='2026.2'");
    click('#editor-form [type=submit]');until("!document.querySelector('#editor-modal').classList.contains('show') && document.querySelector('#content').textContent.includes('Turma Navegador')");
    verify(true,'Cadastrar turma pela interface e persistir');
    $id=js("Array.from(document.querySelectorAll('.class-card')).find(c=>c.textContent.includes('Turma Navegador')).querySelector('[data-edit]').dataset.id");
    click('[data-edit=classes][data-id="'.$id.'"]');until("document.querySelector('#editor-modal').classList.contains('show') && document.querySelector('#field-name')?.value.startsWith('Turma Navegador') && !document.querySelector('#editor-form [type=submit]').disabled");
    verify(js("document.querySelector('#field-name').value === 'Turma Navegador \" <img src=x>' && !document.querySelector('#editor-body img')"),'Texto com aspas e HTML permanece literal na lista e no formulário');
    js("document.querySelector('#field-name').value='Turma Revisada'");click('#editor-form [type=submit]');until("document.querySelector('#content').textContent.includes('Turma Revisada') && !document.querySelector('#editor-modal').classList.contains('show')");verify(true,'Editar turma pela interface');
    click('[data-delete=classes][data-id="'.$id.'"]');until("document.querySelector('#confirm-modal').classList.contains('show')");click('#confirm-action');until("!document.querySelector('#content').textContent.includes('Turma Revisada') && document.querySelector('#content').getAttribute('aria-busy') === 'false'");verify(true,'Confirmar e excluir turma pela interface');
    cdp('Emulation.setDeviceMetricsOverride',['width'=>390,'height'=>844,'deviceScaleFactor'=>1,'mobile'=>true]);
    js("location.hash='overview'");until("!!document.querySelector('.stats-grid') && document.querySelector('#content').getAttribute('aria-busy') === 'false'");
    verify(js('document.documentElement.scrollWidth <= innerWidth'),'Dashboard responsivo em 390px');screenshot('dashboard-mobile');
    click('#menu-toggle');verify(js("document.querySelector('#menu-toggle').getAttribute('aria-expanded') === 'true'"),'Menu móvel abre com estado acessível');
    click('[data-route=students]');until("!!document.querySelector('#search') && document.querySelector('#content').getAttribute('aria-busy') === 'false'");verify(js("!document.querySelector('#sidebar').classList.contains('open')"),'Navegação fecha o menu móvel');screenshot('estudantes-mobile');
    verify(js("Array.from(document.querySelectorAll('input,select')).every(e=>e.type==='hidden'||!!e.labels.length||!!e.getAttribute('aria-label'))"),'Controles da lista possuem rótulos');
    click('#logout');until("location.pathname === '/login.php' && document.readyState === 'complete'");verify(true,'Logout pela interface');
    cdp('Emulation.setDeviceMetricsOverride',['width'=>390,'height'=>844,'deviceScaleFactor'=>1,'mobile'=>true]);
    navigate('http://127.0.0.1:8080/',"document.readyState === 'complete'");verify(js('document.documentElement.scrollWidth <= innerWidth'),'Institucional responsivo em 390px');screenshot('institucional-mobile');
    cdp('Runtime.evaluate',['expression'=>'1']);verify(count($consoleErrors)===0,'Sem exceções JS, erros de rede ou CSP no console');
    foreach(array_unique($consoleErrors) as $error)echo "CONSOLE $error\n";
}catch(Throwable $error){$failures++;echo 'FAIL '.$error->getMessage()."\n";}
finally{fclose($socket);}
echo "\n$checks verificações de navegador, $failures falha(s).\n";
exit($failures?1:0);

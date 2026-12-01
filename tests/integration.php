<?php
declare(strict_types=1);
// Executar apenas em uma base de demonstração descartável, com servidor ativo.
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../app/bootstrap.php';
if ($config['environment'] !== 'development' || ($argv[1] ?? '') !== '--disposable') exit("Use --disposable em development.\n");
$base = $argv[2] ?? 'http://127.0.0.1:8080';
if (!preg_match('~^http://127\.0\.0\.1:\d+$~', $base)) exit("Somente loopback.\n");
$passed=0;
$failed=0;
$testEmails=[];
$jars=[];
function check(bool $condition,string $message): void {
    global $passed,$failed;
    if ($condition) { $passed++; echo "PASS $message\n"; }
    else { $failed++; echo "FAIL $message\n"; }
}
function client(): array {
    global $jars;
    $jar=tempnam(sys_get_temp_dir(),'et-test-');
    $jars[]=$jar;
    return ['jar'=>$jar,'csrf'=>''];
}
function request(array &$client,string $resource,string $method='GET',array $data=[],?int $id=null,array $filters=[],bool $csrf=true): array {
    global $base;
    $url=$base.'/api/index.php?'.http_build_query(array_merge(['resource'=>$resource],$id ? ['id'=>$id] : [],$filters));
    $ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$client['jar'],CURLOPT_COOKIEFILE=>$client['jar'],CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_TIMEOUT=>15]);
    if ($method !== 'GET') curl_setopt_array($ch,[CURLOPT_POSTFIELDS=>json_encode($data),CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-CSRF-Token: '.($csrf ? $client['csrf'] : 'invalido')]]);
    $body=curl_exec($ch);
    if ($body===false) throw new RuntimeException(curl_error($ch));
    $status=curl_getinfo($ch,CURLINFO_HTTP_CODE);
    curl_close($ch);
    $json=json_decode($body,true,512,JSON_THROW_ON_ERROR);
    if (isset($json['csrf'])) $client['csrf']=$json['csrf'];
    return ['status'=>$status,'data'=>$json];
}
function resetTokenFor(string $email): ?string {
    foreach (glob(ROOT.'/storage/mail/*.txt') ?: [] as $file) {
        $body=file_get_contents($file);
        if (str_contains($body,"Para: $email\n") && preg_match('/token=([a-f0-9]{64})/',$body,$matches)) return $matches[1];
    }
    return null;
}
try {
    $anonymous=client();
    request($anonymous,'session');
    check(request($anonymous,'students')['status']===401,'API privada rejeita visitante');
    $ch=curl_init($base.'/dashboard.php');curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false]);curl_exec($ch);check(curl_getinfo($ch,CURLINFO_HTTP_CODE)===302,'Página privada redireciona visitante');curl_close($ch);
    check(request($anonymous,'login','POST',['email'=>'professor@edutrack.test','password'=>'incorreta'],null,[],false)['status']===403,'CSRF inválido bloqueia login');
    check(request($anonymous,'login','POST',['email'=>'professor@edutrack.test','password'=>'incorreta'])['status']===401,'Senha incorreta rejeitada');
    $login=request($anonymous,'login','POST',['email'=>'professor@edutrack.test','password'=>'EduTrack!2026']);
    check($login['status']===200 && $login['data']['user']['name']==='Marina Gomes','Conta de demonstração autentica');
    $dashboard=request($anonymous,'dashboard')['data'];
    check($dashboard['counts']===['students'=>84,'classes'=>4,'assessments'=>12],'Dashboard usa os dados de demonstração');
    $teacherId=(int)$login['data']['user']['id'];
    $average=(float)query('SELECT ROUND(AVG(score),2) FROM grades WHERE teacher_id=?',[$teacherId])->fetchColumn();
    check((float)$dashboard['summary']['average']===$average,'Média do dashboard confere com MySQL');
    $owner=client(); request($owner,'session');
    $other=client(); request($other,'session');
    $nonce=bin2hex(random_bytes(5));
    foreach (['a'=>&$owner,'b'=>&$other] as $suffix=>&$c) {
        $email="teste-$nonce-$suffix@exemplo.test"; $testEmails[]=$email;
        $result=request($c,'register','POST',['name'=>'Professor Teste '.$suffix,'email'=>$email,'password'=>'TesteSeguro!2026','confirmation'=>'TesteSeguro!2026']);
        check($result['status']===200,'Cadastro de professor '.$suffix);
    }
    unset($c);
    $duplicate=client();request($duplicate,'session');
    check(request($duplicate,'register','POST',['name'=>'Duplicado','email'=>$testEmails[0],'password'=>'TesteSeguro!2026','confirmation'=>'TesteSeguro!2026'])['status']===409,'Cadastro duplicado bloqueado');
    check(request($duplicate,'register','POST',['name'=>'Invalido','email'=>'invalido','password'=>'curta','confirmation'=>'curta'])['status']===422,'Validação de cadastro');
    $hash=query('SELECT password_hash FROM teachers WHERE email=?',[$testEmails[0]])->fetchColumn();
    check($hash!=='TesteSeguro!2026' && password_verify('TesteSeguro!2026',$hash),'Senha armazenada por hash verificável');
    $class=request($owner,'classes','POST',['name'=>'Turma Teste','subject'=>'Algoritmos','period'=>'2026.2']); $classId=(int)$class['data']['id'];
    check($class['status']===201,'Criar turma');
    $student=request($owner,'students','POST',['name'=>'Estudante Teste','email'=>'estudante@exemplo.test','registration'=>'TESTE','class_ids'=>[$classId]]);$studentId=(int)$student['data']['id'];
    check($student['status']===201,'Criar estudante e matrícula');
    $assessment=request($owner,'assessments','POST',['name'=>'Avaliação Teste','class_id'=>$classId,'date'=>'2026-11-30','status'=>'Em andamento']);$assessmentId=(int)$assessment['data']['id'];
    check($assessment['status']===201,'Criar avaliação');
    foreach (['classes'=>$classId,'students'=>$studentId,'assessments'=>$assessmentId] as $resource=>$id) {
        check(request($other,$resource,'GET',[],$id)['status']===404,"Isolamento: leitura $resource");
        check(request($other,$resource,'PUT',['name'=>'Invasão'],$id)['status']===404,"Isolamento: edição $resource");
        check(request($other,$resource,'DELETE',[],$id)['status']===404,"Isolamento: exclusão $resource");
        check(request($other,$resource)['data']===[],"Isolamento: listagem $resource");
    }
    check(request($other,'grades','GET',[],$assessmentId)['status']===404,'Isolamento: leitura de notas');
    check(request($other,'grades','PUT',['grades'=>[['student_id'=>$studentId,'score'=>10]]],$assessmentId)['status']===404,'Isolamento: alteração de notas');
    check(request($other,'results','GET',[],null,['class_id'=>$classId])['data']===[],'Isolamento: resultados filtrados');
    check(request($other,'students','POST',['name'=>'Invasão','email'=>'intruso@exemplo.test','registration'=>'INV','class_ids'=>[$classId]])['status']===404,'Isolamento: matrícula em turma alheia');
    $foreignTeacher=query('SELECT id FROM teachers WHERE email=?',[$testEmails[1]])->fetchColumn();
    $foreignKeyBlocked=false;
    try { query('INSERT INTO enrollments VALUES(?,?,?)',[$foreignTeacher,$classId,$studentId]); } catch(PDOException $error) { $foreignKeyBlocked=$error->getCode()==='23000'; }
    check($foreignKeyBlocked,'MySQL bloqueia vínculo entre professores por chave estrangeira');
    check(request($owner,'grades','PUT',['grades'=>[['student_id'=>$studentId,'score'=>11]]],$assessmentId)['status']===422,'Nota fora do intervalo rejeitada');
    check(request($owner,'grades','PUT',['grades'=>[['student_id'=>$studentId,'score'=>8.5]]],$assessmentId)['status']===200,'Lançar nota');
    check((float)request($owner,'results')['data'][0]['score']===8.5,'Nota persiste nos resultados');
    check(request($owner,'classes','PUT',['name'=>'Turma Editada','subject'=>'Lógica','period'=>'2027.1'],$classId)['status']===200,'Editar turma');
    check(request($owner,'students','PUT',['name'=>'Estudante Editado','email'=>'novo@exemplo.test','registration'=>'TESTE','class_ids'=>[$classId]],$studentId)['status']===200,'Editar estudante preservando matrícula');
    check(count(request($owner,'results')['data'])===1,'Editar estudante preserva notas');
    check(request($owner,'assessments','PUT',['name'=>'Avaliação Editada','class_id'=>$classId,'date'=>'2026-12-01','status'=>'Concluída'],$assessmentId)['status']===200,'Editar avaliação');
    $profile=['name'=>'Professor Editado','email'=>$testEmails[0],'current_password'=>'errada','password'=>'','confirmation'=>''];
    check(request($owner,'profile','PUT',$profile)['status']===422,'Perfil exige senha atual');
    $profile['current_password']='TesteSeguro!2026';
    check(request($owner,'profile','PUT',$profile)['status']===200,'Editar perfil');
    check(request($owner,'profile')['data']['name']==='Professor Editado','Perfil atualizado persiste');
    $known=request($duplicate,'forgot','POST',['email'=>$testEmails[0]]);
    $unknown=request($duplicate,'forgot','POST',['email'=>"ausente-$nonce@exemplo.test"]);
    check($known['data']===$unknown['data'],'Recuperação não revela existência da conta');
    $token=resetTokenFor($testEmails[0]);
    check($token!==null && !str_contains(json_encode($known['data']),$token),'Token restrito à caixa local, ausente da API');
    $reset=['token'=>$token,'password'=>'NovaSenha!2026','confirmation'=>'NovaSenha!2026'];
    query('UPDATE password_resets SET expires_at=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 MINUTE) WHERE token_hash=?',[hash('sha256',$token)]);
    check(request($duplicate,'reset','POST',$reset)['status']===422,'Token expirado rejeitado');
    request($duplicate,'forgot','POST',['email'=>$testEmails[0]]);
    $token=(string)resetTokenFor($testEmails[0]);
    // Localiza a mensagem cujo hash ainda existe, sem depender da ordem dos arquivos.
    foreach(glob(ROOT.'/storage/mail/*.txt') ?: [] as $file) { $body=file_get_contents($file); if (str_contains($body,"Para: {$testEmails[0]}\n") && preg_match('/token=([a-f0-9]{64})/',$body,$m) && query('SELECT 1 FROM password_resets WHERE token_hash=?',[hash('sha256',$m[1])])->fetchColumn()) $token=$m[1]; }
    $reset['token']=$token;
    check(request($duplicate,'reset','POST',$reset)['status']===200,'Redefinir senha com token válido');
    check(request($duplicate,'reset','POST',$reset)['status']===422,'Token de uso único rejeita reutilização');
    check(request($owner,'classes')['status']===401,'Redefinição invalida sessões anteriores');
    check(request($owner,'login','POST',['email'=>$testEmails[0],'password'=>'NovaSenha!2026'])['status']===200,'Login com senha redefinida');
    $profile['password']='SenhaAlterada!2026';$profile['confirmation']='SenhaAlterada!2026';$profile['current_password']='NovaSenha!2026';
    check(request($owner,'profile','PUT',$profile)['status']===200,'Alterar senha pelo perfil');
    check(request($owner,'grades','PUT',['grades'=>[['student_id'=>$studentId,'score'=>null]]],$assessmentId)['status']===200 && request($owner,'results')['data']===[],'Remover nota em branco');
    foreach (['assessments'=>$assessmentId,'students'=>$studentId,'classes'=>$classId] as $resource=>$id) check(request($owner,$resource,'DELETE',[],$id)['status']===200,"Excluir $resource");
    check(request($owner,'logout','POST')['status']===200 && request($owner,'profile')['status']===401,'Logout encerra sessão');
    $bucket=hash('sha256','login:account:'.$testEmails[1]);query('INSERT INTO auth_attempts(bucket,attempts,window_start) VALUES(?,15,?) ON DUPLICATE KEY UPDATE attempts=15,window_start=?',[$bucket,time(),time()]);
    check(request($duplicate,'login','POST',['email'=>$testEmails[1],'password'=>'errada'])['status']===429,'Limitação de tentativas repetidas');
} catch(Throwable $error) {
    $failed++;echo 'FAIL Execução interrompida: '.$error->getMessage()."\n";
} finally {
    foreach($testEmails as $email) query('DELETE FROM teachers WHERE email=?',[$email]);
    foreach(glob(ROOT.'/storage/mail/*.txt') ?: [] as $file) { $body=file_get_contents($file); foreach($testEmails as $email) if (str_contains($body,"Para: $email\n")) { unlink($file);break; } }
    foreach($jars as $jar) if(is_file($jar)) unlink($jar);
    query('DELETE FROM auth_attempts');
}
echo "\n$passed aprovado(s), $failed reprovado(s).\n";
exit($failed ? 1 : 0);

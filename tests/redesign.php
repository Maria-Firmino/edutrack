<?php
// Executado por browser.php --redesign, reutilizando a conexão CDP local.
try {
    cdp('Page.enable'); cdp('Runtime.enable'); cdp('Log.enable'); cdp('Network.clearBrowserCookies');
    foreach ([1440,768,390] as $width) {
        cdp('Emulation.setDeviceMetricsOverride',['width'=>$width,'height'=>1000,'deviceScaleFactor'=>1,'mobile'=>$width<800]);
        foreach (['register'=>'cadastro','forgot'=>'recuperacao','reset'=>'redefinicao'] as $page=>$name) {
            navigate('http://127.0.0.1:8080/'.$page.'.php',"document.readyState==='complete' && !!window.jQuery");
            verify(js("document.documentElement.scrollWidth <= innerWidth && getComputedStyle(document.querySelector('.auth-box')).borderRadius === '".($width===390?'24':'28')."px'"),$name.' com identidade nova e sem overflow em '.$width.'px');
            verify(js("Array.from(document.querySelectorAll('input')).every(e=>e.type==='hidden'||!!e.labels.length)"),'Rótulos em '.$name.' / '.$width.'px');
            if($width===1440) screenshot($name);
        }
    }
    cdp('Emulation.setDeviceMetricsOverride',['width'=>1440,'height'=>1000,'deviceScaleFactor'=>1,'mobile'=>false]);
    navigate('http://127.0.0.1:8080/login.php',"document.readyState==='complete' && !!window.jQuery");
    click('#fill-demo'); click('#auth-form [type=submit]'); until("!!document.querySelector('.stats-grid')");
    js("location.hash='assessments'"); until("!!document.querySelector('[data-grades]') && document.querySelector('#content').getAttribute('aria-busy')==='false'");
    click('[data-grades]'); until("document.querySelector('#editor-modal').classList.contains('show') && !!document.querySelector('.grade-input')");
    verify(js("getComputedStyle(document.querySelector('.modal-content')).borderRadius==='24px' && document.querySelectorAll('.grade-input').length>0"),'Editor de notas funcional com nova identidade'); screenshot('notas');
    click('#editor-modal [data-bs-dismiss=modal]');
    js("location.hash='students'"); until("!!document.querySelector('[data-edit=students]') && document.querySelector('#content').getAttribute('aria-busy')==='false'");
    click('[data-edit=students]'); until("document.querySelector('#editor-modal').classList.contains('show') && !!document.querySelector('.checkbox-list')");
    verify(js("document.querySelectorAll('.checkbox-list input').length>0"),'Editor de matrículas preservado'); screenshot('matriculas'); click('#editor-modal [data-bs-dismiss=modal]');
    foreach ([768,390] as $width) {
        cdp('Emulation.setDeviceMetricsOverride',['width'=>$width,'height'=>1000,'deviceScaleFactor'=>1,'mobile'=>true]);
        foreach (['overview','classes','students','assessments','results','profile'] as $route) {
            js('location.hash='.json_encode($route)); until("document.querySelector('#content').getAttribute('aria-busy')==='false' && document.querySelector('[data-route=\"".$route."\"]').classList.contains('active')");
            if($route==='results') until("document.querySelector('#results-content').getAttribute('aria-busy')==='false'");
            verify(js("document.documentElement.scrollWidth<=innerWidth"),$route.' sem overflow em '.$width.'px');
        }
    }
    cdp('Emulation.setEmulatedMedia',['features'=>[['name'=>'prefers-reduced-motion','value'=>'reduce']]]);
    verify(js("getComputedStyle(document.querySelector('.btn')).transitionDuration==='0s'"),'Preferência de movimento reduzido respeitada');
    cdp('Emulation.setEmulatedMedia',['features'=>[]]);
    click('#logout'); until("location.pathname==='/login.php'");
    cdp('Runtime.evaluate',['expression'=>'1']); verify(count($consoleErrors)===0,'Percurso adicional sem erros JS, rede ou CSP');
    foreach(array_unique($consoleErrors) as $error)echo "CONSOLE $error\n";
} catch(Throwable $error) { $failures++; echo 'FAIL '.$error->getMessage()."\n"; }
finally { fclose($socket); }
echo "$checks verificações adicionais, $failures falha(s).\n";
exit($failures?1:0);

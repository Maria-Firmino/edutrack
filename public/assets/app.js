'use strict';
/* jQuery transporta JSON; os textos recebidos são escapados antes da renderização. */
$(function () {
    let csrf = $('meta[name="csrf-token"]').attr('content');
    const escape = value => $('<span>').text(value == null ? '' : String(value)).html().replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    const number = value => value == null ? '—' : Number(value).toLocaleString('pt-BR', { maximumFractionDigits: 2, minimumFractionDigits: 1 });
    const api = (resource, method = 'GET', data = {}, id = null, filters = {}) => new Promise((resolve, reject) => {
        $.ajax({ url: '/api/index.php?' + $.param({ resource, ...(id ? { id } : {}), ...filters }), method,
            contentType: 'application/json', dataType: 'json', headers: { 'X-CSRF-Token': csrf },
            data: method === 'GET' ? undefined : JSON.stringify(data), timeout: 15000
        }).done(resolve).fail(xhr => {
            if (xhr.status === 401 && $('body').data('page') === 'dashboard') location.href = '/login.php';
            reject(new Error(xhr.responseJSON?.error || 'Não foi possível comunicar com o servidor. Tente novamente.'));
        });
    });
    let feedbackTimer;
    function notify(message, error = false) {
        clearTimeout(feedbackTimer);
        $('#feedback').toggleClass('error', error).text(message);
        feedbackTimer = setTimeout(() => $('#feedback').empty(), 7000);
    }
    function formData(form) { return Object.fromEntries(new FormData(form).entries()); }
    $('#fill-demo').on('click', () => { $('#email').val('professor@edutrack.test'); $('#password').val('EduTrack!2026'); });
    $('#auth-form').on('submit', async function (event) {
        event.preventDefault();
        const form = this, button = $(form).find('[type=submit]'), label = button.text();
        $('#form-error').empty().removeClass('success'); button.prop('disabled', true).text('Aguarde…');
        try {
            const action = $(form).data('action');
            const result = await api(action, 'POST', formData(form));
            if (action === 'login' || action === 'register') { csrf = result.csrf; location.href = '/dashboard.php'; }
            else { $('#form-error').addClass('success').text(result.message); form.reset(); if (action === 'reset') button.hide(); }
        } catch (error) { $('#form-error').text(error.message); }
        finally { button.prop('disabled', false).text(label); }
    });
    if ($('body').data('page') !== 'dashboard') return;

    const routes = { overview: 'Visão geral', classes: 'Turmas', students: 'Estudantes', assessments: 'Avaliações', results: 'Resultados', profile: 'Configurações' };
    const singular = { classes: 'turma', students: 'estudante', assessments: 'avaliação' };
    let cache = {}, generation = 0, currentRoute = 'overview';
    const modal = new bootstrap.Modal('#editor-modal');
    const confirmModal = new bootstrap.Modal('#confirm-modal');
    let confirmationCallback = null;
    function confirm(message, callback) { $('#confirm-message').text(message); confirmationCallback = callback; confirmModal.show(); }
    $('#confirm-action').on('click', async function () {
        $(this).prop('disabled', true);
        try { await confirmationCallback(); confirmModal.hide(); }
        catch (error) { notify(error.message, true); }
        finally { $(this).prop('disabled', false); }
    });
    $('#menu-toggle').on('click', function () { const open = $('#sidebar').toggleClass('open').hasClass('open'); $(this).attr('aria-expanded', String(open)); });
    $(document).on('keydown', function (event) {
        if (event.key === 'Escape' && $('#sidebar').hasClass('open')) {
            $('#sidebar').removeClass('open');
            $('#menu-toggle').attr('aria-expanded', 'false').trigger('focus');
        }
    });
    $('#logout').on('click', async () => { try { await api('logout', 'POST'); location.href = '/login.php'; } catch (error) { notify(error.message, true); } });
    const heading = (title, subtitle, action = '') => `<div class="page-heading"><div><h1>${escape(title)}</h1><p>${escape(subtitle)}</p></div>${action}</div>`;
    const button = route => `<button class="btn btn-primary" data-create="${route}">+ ${route === 'students' ? 'Novo estudante' : 'Nova ' + singular[route]}</button>`;
    const badge = status => `<span class="status ${status === 'Concluída' ? 'done' : status === 'Em andamento' ? 'in-progress' : ''}">${escape(status)}</span>`;
    const empty = message => `<div class="empty">${escape(message)}</div>`;
    const actions = (route, id) => `<div class="action-buttons"><button class="btn btn-sm btn-light" data-detail="${route}" data-id="${id}">Ver</button>${route === 'assessments' ? `<button class="btn btn-sm btn-outline-primary" data-grades="${id}">Notas</button>` : ''}<button class="btn btn-sm btn-light" data-edit="${route}" data-id="${id}">Editar</button><button class="btn btn-sm btn-light text-danger" data-delete="${route}" data-id="${id}">Excluir</button></div>`;
    const table = (headers, rows, message = 'Nenhum registro encontrado.') => rows.length ? `<div class="table-responsive"><table class="table"><thead><tr>${headers.map(h => `<th scope="col">${escape(h)}</th>`).join('')}</tr></thead><tbody>${rows.join('')}</tbody></table></div>` : empty(message);
    const className = id => cache.classes.find(c => Number(c.id) === Number(id))?.name || '—';
    const options = (items, selected = '', all = '') => (all ? `<option value="">${escape(all)}</option>` : '') + items.map(item => `<option value="${Number(item.id)}" ${Number(item.id) === Number(selected) ? 'selected' : ''}>${escape(item.name)}</option>`).join('');
    function summaryCards(items) { return `<div class="stats-grid">${items.map(([label, value, note]) => `<article class="stat-card"><span class="stat-label">${escape(label)}</span><strong>${escape(value)}</strong><small>${escape(note)}</small></article>`).join('')}</div>`; }
    function bars(records) {
        if (!records.some(r => r.average != null)) return empty('Lance notas para visualizar o desempenho.');
        return `<div class="bars" role="img" aria-label="${escape(records.map((r, i) => `A${i+1}: ${r.name}, média ${number(r.average)}`).join('; '))}">${records.map((r,i) => `<div class="bar-item" title="${escape(r.name)}: ${number(r.average)}"><span class="bar-value">${number(r.average)}</span><span class="bar" data-height="${r.average == null ? 0 : Math.max(1,Number(r.average)*15)}"></span><small>A${i+1}</small></div>`).join('')}</div>`;
    }
    function sizeCharts() {
        $('.bar[data-height]').each(function () { this.style.height = this.dataset.height + 'px'; });
        $('.donut-fill').each(function () { this.style.strokeDasharray = `${Number(this.dataset.percent) * 3.14159} 314.159`; });
    }
    function overview(data) {
        const c = data.counts, s = data.summary, percent = Number(s.total) ? Math.round(Number(s.approved) / Number(s.total) * 100) : 0;
        const date = new Date().toLocaleDateString('pt-BR', { day:'numeric', month:'long', year:'numeric' });
        return heading('Visão geral', 'Acompanhe o desempenho das suas turmas e gerencie suas atividades acadêmicas.', `<span class="heading-date">${escape(date)}</span>`).replace('class="page-heading"', 'class="page-heading overview-heading"') +
            summaryCards([['Estudantes', c.students, 'Trajetórias em acompanhamento'], ['Turmas', c.classes, 'Espaços de aprendizagem'], ['Avaliações', c.assessments, 'Atividades cadastradas'], ['Média geral', number(s.average), 'Considerando as notas lançadas']]) +
            `<div class="chart-grid"><section class="panel"><div class="panel-header"><div><h2>Desempenho por avaliação</h2><p class="panel-subtitle">Média das últimas avaliações com ou sem notas</p></div><span class="chart-header-label">0 a 10</span></div>${bars(data.recent.slice().reverse())}</section><section class="panel"><h2>Distribuição de notas</h2><p class="panel-subtitle">Uma visão de cada resultado lançado</p><div class="donut-section"><div class="donut" role="img" aria-label="${percent}% das notas são iguais ou superiores a sete"><svg viewBox="0 0 120 120" aria-hidden="true"><circle class="donut-base" cx="60" cy="60" r="50"/><circle class="donut-fill" cx="60" cy="60" r="50" data-percent="${percent}"/></svg><div class="donut-label">${s.total > 0 ? percent + '%' : '—'}<small>notas ≥ 7</small></div></div><div class="chart-legend"><div class="legend-row"><i class="legend-dot"></i> Aprovadas <strong>${Number(s.approved)}</strong></div><div class="legend-row"><i class="legend-dot amber"></i> Em revisão <strong>${Number(s.total)-Number(s.approved)}</strong></div></div></div><p class="chart-note">Referência de acompanhamento: nota 7,0.</p></section></div>` +
            `<section class="panel"><div class="panel-header"><div><h2>Avaliações recentes</h2><p class="panel-subtitle">O que está acontecendo nas suas turmas</p></div>${button('assessments')}</div>${table(['Avaliação', 'Turma', 'Média', 'Status'], data.recent.slice(0,5).map(r => `<tr><td><a href="#assessments" data-grades="${r.id}">${escape(r.name)}</a><small>${escape(r.date.split('-').reverse().join('/'))}</small></td><td>${escape(r.class_name)}</td><td>${number(r.average)}</td><td>${badge(r.status)}</td></tr>`), 'Cadastre sua primeira avaliação para começar.')}</section>`;
    }
    async function load() {
        const run = ++generation;
        currentRoute = location.hash.slice(1).split('?')[0] || 'overview';
        if (!routes[currentRoute]) { location.hash = 'overview'; return; }
        $('#sidebar').removeClass('open'); $('#menu-toggle').attr('aria-expanded','false');
        $('[data-route]').removeClass('active').removeAttr('aria-current'); $(`[data-route="${currentRoute}"]`).addClass('active').attr('aria-current','page');
        $('#breadcrumb').text(routes[currentRoute]); document.title = routes[currentRoute] + ' | EduTrack';
        $('#content').attr('aria-busy','true').html('<p class="loading">Carregando informações…</p>');
        try {
            const classes = await api('classes');
            if (run !== generation) return;
            cache.classes = classes;
            let html;
            if (currentRoute === 'overview') html = overview(await api('dashboard'));
            else if (currentRoute === 'profile') html = profile(await api('profile'));
            else if (currentRoute === 'results') { const [students, assessments] = await Promise.all([api('students'),api('assessments')]); cache.students = students; cache.assessments = assessments; html = resultsShell(); }
            else {
                cache[currentRoute] = currentRoute === 'classes' ? classes : await api(currentRoute);
                html = heading(routes[currentRoute], { classes:'Organize os espaços onde a aprendizagem acontece.', students:'Cada estudante tem uma trajetória. Acompanhe de perto.', assessments:'Do planejamento ao resultado, tudo em um só lugar.' }[currentRoute],button(currentRoute)) +
                    `<section class="${currentRoute === 'classes' ? '' : 'panel'}"><div class="toolbar"><label class="visually-hidden" for="search">Pesquisar</label><input id="search" class="form-control search" type="search" placeholder="Pesquisar ${routes[currentRoute].toLowerCase()}…">${currentRoute !== 'classes' ? `<label class="visually-hidden" for="class-filter">Filtrar por turma</label><select id="class-filter" class="form-select">${options(classes,'','Todas as turmas')}</select>` : ''}${currentRoute === 'assessments' ? '<label class="visually-hidden" for="status-filter">Filtrar por status</label><select id="status-filter" class="form-select"><option value="">Todos os status</option><option>Planejada</option><option>Em andamento</option><option>Concluída</option></select>' : ''}</div><div id="list"></div><p class="table-count" id="list-count"></p></section>`;
            }
            if (run !== generation) return;
            $('#content').html(html); sizeCharts();
            if (['classes','students','assessments'].includes(currentRoute)) renderList();
            if (currentRoute === 'results') { await loadResults(); }
        } catch (error) {
            if (run === generation) $('#content').html(`<section class="panel"><h1>Não foi possível carregar</h1><p>${escape(error.message)}</p><button class="btn btn-primary" id="retry">Tentar novamente</button></section>`);
        } finally { if (run === generation) $('#content').attr('aria-busy','false'); }
    }
    function renderList() {
        const term = ($('#search').val() || '').toLowerCase(), classId = $('#class-filter').val(), status = $('#status-filter').val();
        const records = cache[currentRoute].filter(r => Object.values(r).some(v => String(v).toLowerCase().includes(term)) && (!classId || (currentRoute === 'students' ? r.class_ids.map(String).includes(classId) : String(r.class_id) === classId)) && (!status || r.status === status));
        let html;
        if (currentRoute === 'classes') html = records.length ? `<div class="class-grid">${records.map(r => `<article class="panel class-card"><span class="class-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 5h18v16H3ZM3 9h18M8 2v5M16 2v5"/></svg></span><h2>${escape(r.name)}</h2><p>${escape(r.subject)}</p><div class="class-meta"><span>${r.student_count} estudantes</span><span>${escape(r.period)}</span></div>${actions('classes',r.id)}</article>`).join('')}</div>` : empty('Nenhuma turma encontrada. Cadastre uma turma para começar.');
        else if (currentRoute === 'students') html = table(['Estudante','Matrícula','Turmas','Ações'],records.map(r => `<tr><td>${escape(r.name)}<small>${escape(r.email)}</small></td><td>${escape(r.registration)}</td><td>${r.class_ids.map(id => escape(className(id))).join(', ') || 'Sem turma'}</td><td>${actions('students',r.id)}</td></tr>`));
        else html = table(['Avaliação','Turma','Data','Status','Ações'],records.map(r => `<tr><td>${escape(r.name)}</td><td>${escape(className(r.class_id))}</td><td>${escape(r.date.split('-').reverse().join('/'))}</td><td>${badge(r.status)}</td><td>${actions('assessments',r.id)}</td></tr>`));
        $('#list').html(html); $('#list-count').text(`${records.length} registro(s) encontrado(s)`);
    }
    $('#content').on('click','#retry',load).on('input change','#search, #class-filter, #status-filter',renderList);
    function input(label, name, value = '', type = 'text', extra = '') { return `<div><label for="field-${name}">${label}</label><input class="form-control" id="field-${name}" name="${name}" type="${type}" value="${escape(value)}" required ${extra}></div>`; }
    let editor = null;
    async function openEditor(route, id = null) {
        try {
            const record = id ? await api(route,'GET',{},id) : {};
            let fields = input('Nome','name',record.name,'text','maxlength="120"');
            if (route === 'classes') fields += input('Disciplina','subject',record.subject,'text','maxlength="120"') + input('Período letivo','period',record.period || '2026.2','text','maxlength="40"');
            if (route === 'students') fields += input('E-mail','email',record.email,'email','maxlength="190"') + input('Matrícula','registration',record.registration,'text','maxlength="40"') + `<div class="full-width"><label>Turmas do estudante</label><div class="checkbox-list" role="group" aria-label="Turmas do estudante">${cache.classes.map(c => `<label><input type="checkbox" name="class_ids" value="${c.id}" ${(record.class_ids || []).map(Number).includes(Number(c.id)) ? 'checked' : ''}>${escape(c.name)} · ${escape(c.subject)}</label>`).join('') || 'Cadastre uma turma para associar estudantes.'}</div><small class="muted">Remover uma matrícula exclui as notas do estudante nessa turma.</small></div>`;
            if (route === 'assessments') fields += `<div><label for="field-class_id">Turma</label><select class="form-select" id="field-class_id" name="class_id" required>${options(cache.classes,record.class_id,'Selecione uma turma')}</select></div>` + input('Data','date',record.date,'date') + `<div><label for="field-status">Status</label><select class="form-select" name="status" id="field-status">${['Planejada','Em andamento','Concluída'].map(s=>`<option ${record.status === s ? 'selected' : ''}>${s}</option>`).join('')}</select></div>`;
            editor = { route, id, record };
            $('#editor-title').text(`${id ? 'Editar' : 'Cadastrar'} ${singular[route]}`); $('#editor-body').html(`<div class="form-grid">${fields}</div>`); $('#editor-error').empty(); $('#editor-form [type=submit]').show(); modal.show();
        } catch (error) { notify(error.message,true); }
    }
    $(document).on('click','[data-create]',function () { openEditor(this.dataset.create); }).on('click','[data-edit]',function () { openEditor(this.dataset.edit,Number(this.dataset.id)); }).on('click','[data-delete]',function () {
        const route = this.dataset.delete, id = Number(this.dataset.id);
        confirm(`Excluir esta ${singular[route]}? Os vínculos e as notas relacionados também serão removidos. Esta operação não pode ser desfeita.`,async () => { await api(route,'DELETE',{},id); notify('Registro excluído.'); await load(); });
    });
    $('#editor-modal').on('shown.bs.modal', () => $('#editor-body').find('input:not([type=hidden]),select,button').first().trigger('focus'));
    $('#editor-form').on('submit', async function (event) {
        event.preventDefault();
        const button = $(this).find('[type=submit]'); button.prop('disabled',true); $('#editor-error').empty();
        try {
            if (editor.route === 'grades') {
                const grades = $('#editor-body [data-student]').map(function () { return { student_id:Number(this.dataset.student), score:this.value === '' ? null : Number(this.value) }; }).get();
                await api('grades','PUT',{ grades },editor.id);
            } else {
                const data = formData(this);
                if (editor.route === 'students') {
                    data.class_ids = $(this).find('[name=class_ids]:checked').map(function () { return Number(this.value); }).get();
                    const removed = (editor.record.class_ids || []).some(id => !data.class_ids.includes(Number(id)));
                    if (removed) {
                        // A confirmação nativa evita sobrepor duas janelas Bootstrap.
                        if (!window.confirm('Remover matrícula(s) e excluir as respectivas notas?')) return;
                    }
                }
                await api(editor.route,editor.id ? 'PUT' : 'POST',data,editor.id);
            }
            modal.hide(); notify('Alterações salvas.'); await load();
        } catch (error) { $('#editor-error').text(error.message); }
        finally { button.prop('disabled',false); }
    });
    $(document).on('click','[data-grades]',async function (event) {
        event.preventDefault();
        try {
            const id = Number(this.dataset.grades), [assessment, students] = await Promise.all([api('assessments','GET',{},id),api('grades','GET',{},id)]);
            editor = { route:'grades',id };
            $('#editor-title').text('Notas · ' + assessment.name); $('#editor-error').empty();
            $('#editor-body').html(`<p class="muted">${escape(className(assessment.class_id))} · Notas de 0 a 10. Deixe em branco para remover uma nota.</p>${table(['Estudante','Matrícula','Nota'], students.map(s=>`<tr><td><label class="m-0" for="grade-${s.id}">${escape(s.name)}</label></td><td>${escape(s.registration)}</td><td><input id="grade-${s.id}" class="form-control grade-input" type="number" min="0" max="10" step="0.01" data-student="${s.id}" value="${s.score == null ? '' : Number(s.score)}"></td></tr>`),'Esta turma ainda não tem estudantes matriculados.')}`);
            $('#editor-form [type=submit]').toggle(students.length > 0); modal.show();
        } catch (error) { notify(error.message,true); }
    });
    $(document).on('click','[data-detail]',async function () {
        const route = this.dataset.detail,id = Number(this.dataset.id);
        try {
            const record = await api(route,'GET',{},id);
            const filter = route === 'classes' ? { class_id:id } : route === 'students' ? { student_id:id } : { assessment_id:id };
            const results = await api('results','GET',{},null,filter);
            let extra = '';
            if (route === 'classes') {
                const [students,assessments] = await Promise.all([api('students'),api('assessments')]);
                extra = `<h3 class="mt-4">Estudantes matriculados</h3>${table(['Nome','Matrícula'],students.filter(s=>s.class_ids.map(Number).includes(id)).map(s=>`<tr><td>${escape(s.name)}</td><td>${escape(s.registration)}</td></tr>`))}<h3 class="mt-4">Avaliações vinculadas</h3>${table(['Avaliação','Status'],assessments.filter(a=>Number(a.class_id) === id).map(a=>`<tr><td>${escape(a.name)}</td><td>${badge(a.status)}</td></tr>`))}`;
            }
            const avg = results.length ? results.reduce((sum,r)=>sum+Number(r.score),0)/results.length : null;
            editor = null; $('#editor-title').text(record.name); $('#editor-error').empty(); $('#editor-form [type=submit]').hide();
            $('#editor-body').html(`<div class="detail-summary"><strong>Média: ${number(avg)}</strong><span class="ms-3 muted">${results.length} nota(s) lançada(s)</span></div>${route === 'students' ? `<p>${escape(record.email)} · Matrícula ${escape(record.registration)}</p>` : ''}${table(['Estudante','Avaliação','Nota'], results.map(r=>`<tr><td>${escape(r.student_name)}</td><td>${escape(r.assessment_name)}</td><td>${number(r.score)}</td></tr>`),'Ainda não há notas lançadas.')}${extra}`); modal.show();
        } catch (error) { notify(error.message,true); }
    });
    function profile(user) {
        return heading('Seu perfil','Cuide das informações da sua conta.') + `<section class="panel profile-panel"><h2>Informações pessoais e segurança</h2><form id="profile-form"><div class="form-grid">${input('Nome','name',user.name,'text','maxlength="120"')}${input('E-mail','email',user.email,'email','maxlength="190"')}<div class="full-width">${input('Senha atual · obrigatória para salvar','current_password','','password','autocomplete="current-password" maxlength="72"')}</div><div><label for="new-password">Nova senha (opcional)</label><input id="new-password" class="form-control" type="password" name="password" minlength="10" maxlength="72" autocomplete="new-password"></div><div><label for="confirm-password">Confirme a nova senha</label><input id="confirm-password" class="form-control" type="password" name="confirmation" maxlength="72" autocomplete="new-password"></div></div><p class="small muted mt-3">Use de 10 a 72 bytes. Ao salvar, as outras sessões da conta serão encerradas.</p><div id="profile-error" class="form-message" role="alert"></div><button class="btn btn-primary mt-2" type="submit">Salvar perfil</button></form></section>`;
    }
    $('#content').on('submit','#profile-form',async function(event) {
        event.preventDefault(); const button = $(this).find('[type=submit]').prop('disabled',true);
        try { await api('profile','PUT',formData(this)); notify('Perfil atualizado.'); location.reload(); }
        catch(error) { $('#profile-error').text(error.message); }
        finally { button.prop('disabled',false); }
    });
    function resultsShell() {
        return heading('Resultados','Transforme cada resultado em uma oportunidade de aprendizagem.') + `<section class="panel"><div class="toolbar"><label class="visually-hidden" for="result-class">Turma</label><select id="result-class" class="form-select">${options(cache.classes,'','Todas as turmas')}</select><label class="visually-hidden" for="result-student">Estudante</label><select id="result-student" class="form-select">${options(cache.students,'','Todos os estudantes')}</select><label class="visually-hidden" for="result-assessment">Avaliação</label><select id="result-assessment" class="form-select">${options(cache.assessments,'','Todas as avaliações')}</select></div><div id="results-content"></div></section>`;
    }
    let resultGeneration = 0;
    async function loadResults() {
        const run = ++resultGeneration;
        $('#results-content').attr('aria-busy','true').html('<p class="loading">Consultando resultados…</p>');
        try {
            const rows = await api('results','GET',{},null,{class_id:$('#result-class').val(),student_id:$('#result-student').val(),assessment_id:$('#result-assessment').val()});
            if (run !== resultGeneration || currentRoute !== 'results') return;
            const avg = rows.length ? rows.reduce((sum,r)=>sum+Number(r.score),0)/rows.length : null;
            const groups = new Map();
            rows.forEach(r => { const g = groups.get(r.assessment_id) || {name:r.assessment_name,total:0,count:0};g.total+=Number(r.score);g.count++;groups.set(r.assessment_id,g); });
            $('#results-content').html(`<div class="detail-summary"><strong>Média: ${number(avg)}</strong><span class="ms-3 muted">${rows.length} nota(s) · ${new Set(rows.map(r=>r.student_id)).size} estudante(s)</span></div><section class="mb-4"><h2 class="mb-3">Média por avaliação</h2>${bars(Array.from(groups.values()).slice(0,8).map(g=>({name:g.name,average:g.total/g.count})))}</section>${table(['Estudante','Turma','Avaliação','Nota','Situação'], rows.map(r=>`<tr><td>${escape(r.student_name)}<small>${escape(r.registration)}</small></td><td>${escape(r.class_name)}</td><td>${escape(r.assessment_name)}</td><td>${number(r.score)}</td><td><span class="status ${Number(r.score)>=7?'done':'review'}">${Number(r.score)>=7?'Aprovada':'Em revisão'}</span></td></tr>`),'Nenhuma nota encontrada para os filtros selecionados.')}`); sizeCharts();
        } catch(error) { if (run === resultGeneration) $('#results-content').html(`<p class="form-message">${escape(error.message)}</p>`); }
        finally { if (run === resultGeneration) $('#results-content').attr('aria-busy','false'); }
    }
    $('#content').on('change','#result-class, #result-student, #result-assessment',loadResults);
    $(window).on('hashchange',load); load();
});

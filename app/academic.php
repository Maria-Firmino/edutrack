<?php
declare(strict_types=1);

function academicAction(string $resource, string $method, int $id, array $data, int $teacher): never {
    if ($resource === 'dashboard' && $method === 'GET') {
        $counts = [];
        foreach (['students','classes','assessments'] as $table) $counts[$table] = (int)query("SELECT COUNT(*) FROM $table WHERE teacher_id = ?", [$teacher])->fetchColumn();
        $summary = query('SELECT ROUND(AVG(score),2) AS average, COUNT(*) AS total, COALESCE(SUM(score >= 7),0) AS approved FROM grades WHERE teacher_id = ?', [$teacher])->fetch();
        $recent = query('SELECT a.*, c.name AS class_name, ROUND(AVG(g.score),2) AS average, COUNT(g.student_id) AS graded FROM assessments a JOIN classes c ON c.id=a.class_id AND c.teacher_id=a.teacher_id LEFT JOIN grades g ON g.assessment_id=a.id AND g.teacher_id=a.teacher_id WHERE a.teacher_id=? GROUP BY a.id,c.name ORDER BY a.date DESC,a.id DESC LIMIT 8', [$teacher])->fetchAll();
        respond(['counts'=>$counts,'summary'=>$summary,'recent'=>$recent]);
    }
    if ($resource === 'results' && $method === 'GET') {
        $params = [$teacher];
        $where = 'g.teacher_id = ?';
        foreach (['class_id','assessment_id','student_id'] as $field) {
            if (!empty($_GET[$field])) { $where .= " AND g.$field = ?"; $params[] = (int)$_GET[$field]; }
        }
        $rows = query("SELECT g.*, s.name AS student_name, s.registration, c.name AS class_name, a.name AS assessment_name FROM grades g JOIN students s ON s.id=g.student_id AND s.teacher_id=g.teacher_id JOIN classes c ON c.id=g.class_id AND c.teacher_id=g.teacher_id JOIN assessments a ON a.id=g.assessment_id AND a.teacher_id=g.teacher_id WHERE $where ORDER BY s.name,a.date", $params)->fetchAll();
        respond($rows);
    }
    if ($resource === 'grades') {
        $assessment = owned('assessments',$id,$teacher);
        if ($method === 'GET') respond(query('SELECT s.id,s.name,s.registration,g.score FROM enrollments e JOIN students s ON s.id=e.student_id AND s.teacher_id=e.teacher_id LEFT JOIN grades g ON g.student_id=s.id AND g.teacher_id=s.teacher_id AND g.assessment_id=? WHERE e.class_id=? AND e.teacher_id=? ORDER BY s.name', [$id,$assessment['class_id'],$teacher])->fetchAll());
        if ($method !== 'PUT') fail('Método não permitido.',405);
        $grades = $data['grades'] ?? null;
        if (!is_array($grades) || count($grades) > 2000) fail('Lista de notas inválida.');
        db()->beginTransaction();
        try {
            foreach ($grades as $grade) {
                $student = filter_var($grade['student_id'] ?? null,FILTER_VALIDATE_INT);
                $score = $grade['score'] ?? null;
                if (!$student || !query('SELECT 1 FROM enrollments WHERE teacher_id=? AND class_id=? AND student_id=?',[$teacher,$assessment['class_id'],$student])->fetchColumn()) throw new InvalidArgumentException('Estudante não matriculado nesta turma.');
                if ($score === null || $score === '') {
                    query('DELETE FROM grades WHERE teacher_id=? AND assessment_id=? AND student_id=?',[$teacher,$id,$student]);
                } else {
                    if (!is_numeric($score) || !is_finite((float)$score) || $score < 0 || $score > 10) throw new InvalidArgumentException('Informe notas de 0 a 10.');
                    query('INSERT INTO grades(teacher_id,class_id,assessment_id,student_id,score) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE score=?',[$teacher,$assessment['class_id'],$id,$student,$score,$score]);
                }
            }
            db()->commit();
        } catch (InvalidArgumentException $error) { db()->rollBack(); fail($error->getMessage()); }
        catch (Throwable $error) { db()->rollBack(); throw $error; }
        respond(['message'=>'Notas salvas.']);
    }
    if (!in_array($resource,['students','classes','assessments'],true)) fail('Endpoint não encontrado.',404);
    if ($method === 'GET') {
        if ($id) {
            $record = owned($resource,$id,$teacher);
            if ($resource === 'students') $record['class_ids'] = array_column(query('SELECT class_id FROM enrollments WHERE teacher_id=? AND student_id=?',[$teacher,$id])->fetchAll(),'class_id');
            respond($record);
        }
        $records = query("SELECT * FROM $resource WHERE teacher_id=? ORDER BY name,id",[$teacher])->fetchAll();
        foreach ($records as &$record) {
            if ($resource === 'students') $record['class_ids'] = array_column(query('SELECT class_id FROM enrollments WHERE teacher_id=? AND student_id=?',[$teacher,$record['id']])->fetchAll(),'class_id');
            if ($resource === 'classes') $record['student_count'] = (int)query('SELECT COUNT(*) FROM enrollments WHERE teacher_id=? AND class_id=?',[$teacher,$record['id']])->fetchColumn();
        }
        respond($records);
    }
    if ($method === 'DELETE') {
        owned($resource,$id,$teacher);
        query("DELETE FROM $resource WHERE id=? AND teacher_id=?",[$id,$teacher]);
        respond(['message'=>'Registro excluído.']);
    }
    if (!in_array($method,['POST','PUT'],true)) fail('Método não permitido.',405);
    if ($method === 'PUT') owned($resource,$id,$teacher);
    $fields = ['name'=>textField($data,'name')];
    $classIds = [];
    if ($resource === 'students') {
        $fields['email'] = emailField($data);
        $fields['registration'] = textField($data,'registration',40);
        if (!is_array($data['class_ids'] ?? null)) fail('Selecione as turmas.');
        foreach (array_unique($data['class_ids']) as $class) {
            owned('classes',(int)$class,$teacher);
            $classIds[] = (int)$class;
        }
    } elseif ($resource === 'classes') {
        $fields['subject'] = textField($data,'subject');
        $fields['period'] = textField($data,'period',40);
    } else {
        $fields['class_id'] = (int)($data['class_id'] ?? 0);
        owned('classes',$fields['class_id'],$teacher);
        if ($method === 'PUT') {
            $old = owned($resource,$id,$teacher);
            if ((int)$old['class_id'] !== $fields['class_id'] && query('SELECT 1 FROM grades WHERE teacher_id=? AND assessment_id=? LIMIT 1',[$teacher,$id])->fetchColumn()) fail('Uma avaliação com notas não pode mudar de turma.');
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d',(string)($data['date'] ?? ''));
        if (!$date || $date->format('Y-m-d') !== ($data['date'] ?? '')) fail('Informe uma data válida.');
        $fields['date'] = $date->format('Y-m-d');
        $fields['status'] = (string)($data['status'] ?? 'Planejada');
        if (!in_array($fields['status'],['Planejada','Em andamento','Concluída'],true)) fail('Status inválido.');
    }
    db()->beginTransaction();
    try {
        if ($method === 'POST') {
            $names = implode(',',array_keys($fields));
            $marks = implode(',',array_fill(0,count($fields),'?'));
            query("INSERT INTO $resource(teacher_id,$names) VALUES(?,$marks)",array_merge([$teacher],array_values($fields)));
            $id = (int)db()->lastInsertId();
        } else {
            $set = implode(',',array_map(fn($f)=> "$f=?",array_keys($fields)));
            query("UPDATE $resource SET $set WHERE id=? AND teacher_id=?",array_merge(array_values($fields),[$id,$teacher]));
        }
        if ($resource === 'students') {
            $previous = array_column(query('SELECT class_id FROM enrollments WHERE teacher_id=? AND student_id=?',[$teacher,$id])->fetchAll(),'class_id');
            foreach (array_diff($previous,$classIds) as $class) {
                // Remover matrícula também remove as notas daquela turma por FK; a UI pede confirmação.
                query('DELETE FROM enrollments WHERE teacher_id=? AND student_id=? AND class_id=?',[$teacher,$id,$class]);
            }
            foreach (array_diff($classIds,$previous) as $class) query('INSERT INTO enrollments VALUES(?,?,?)',[$teacher,$class,$id]);
        }
        db()->commit();
    } catch (Throwable $error) { db()->rollBack(); throw $error; }
    respond(['id'=>$id,'message'=>'Registro salvo.'],$method === 'POST' ? 201 : 200);
}

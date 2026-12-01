<?php
declare(strict_types=1);
// CLI: php scripts/init.php --demo ; o schema deve ser importado antes.
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../app/bootstrap.php';
if (($argv[1] ?? '') !== '--demo' || $config['environment'] !== 'development') {
    exit("Dados fictícios permitidos somente com --demo em development.\n");
}
if ((int)query('SELECT COUNT(*) FROM teachers')->fetchColumn() > 0) exit("Banco não está vazio. Nenhum dado foi alterado.\n");
db()->beginTransaction();
try {
    foreach (['Marina Gomes', 'Rafael Lima'] as $index => $name) {
        query('INSERT INTO teachers(name,email,password_hash) VALUES(?,?,?)', [$name, $index === 0 ? 'professor@edutrack.test' : 'outro@edutrack.test', password_hash('EduTrack!2026', PASSWORD_DEFAULT)]);
        $teacher = (int)db()->lastInsertId();
        $subjects = ['Introdução à Programação', 'Matemática Discreta', 'Algoritmos', 'Fundamentos da Computação'];
        foreach ($subjects as $i => $subject) {
            query('INSERT INTO classes(teacher_id,name,subject,period) VALUES(?,?,?,?)', [$teacher, 'Turma 0' . ($i+1), $subject, '2026.2']);
            $class = (int)db()->lastInsertId();
            $students = [];
            $first = ['Ana', 'Bruno', 'Carla', 'Diego', 'Elisa', 'Felipe', 'Giovana', 'Hugo', 'Isabela', 'João', 'Lara', 'Lucas', 'Manuela', 'Nicolas', 'Olívia', 'Pedro', 'Rafaela', 'Samuel', 'Sofia', 'Vitor', 'Yasmin'];
            foreach ($first as $j => $firstName) {
                $n = $i * 21 + $j + 1;
                query('INSERT INTO students(teacher_id,name,email,registration) VALUES(?,?,?,?)', [$teacher, $firstName . ' ' . ['Silva', 'Costa', 'Souza', 'Oliveira'][$i], "estudante{$n}@exemplo.test", 'ET' . str_pad((string)$n, 4, '0', STR_PAD_LEFT)]);
                $student = (int)db()->lastInsertId();
                $students[] = $student;
                query('INSERT INTO enrollments VALUES(?,?,?)', [$teacher, $class, $student]);
            }
            for ($a = 0; $a < 3; $a++) {
                query('INSERT INTO assessments(teacher_id,class_id,name,date,status) VALUES(?,?,?,?,?)', [$teacher, $class, ['Atividade prática', 'Avaliação de unidade', 'Projeto final'][$a] . ' — ' . $subject, '2026-11-' . (10 + $i*3 + $a), $a === 2 ? 'Em andamento' : 'Concluída']);
                $assessment = (int)db()->lastInsertId();
                foreach ($students as $j => $student) {
                    if ($a === 2 && $j > 12) continue;
                    $score = $j % 5 === 0 ? 5.5 + $a * .2 : min(10, 7.5 + (($j + $i + $a) % 6) * .45);
                    query('INSERT INTO grades VALUES(?,?,?,?,?)', [$teacher, $class, $assessment, $student, $score]);
                }
            }
        }
    }
    db()->commit();
    echo "Demonstração criada: professor@edutrack.test / EduTrack!2026\n";
} catch (Throwable $error) {
    db()->rollBack();
    throw $error;
}

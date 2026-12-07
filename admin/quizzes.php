<?php
$page_title='Manajemen Quiz';
require_once '../includes/functions.php';
require_admin();
$error=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        verify_csrf();
        $action=$_POST['action']??'';
        if ($action==='save_quiz') {
            $id=(int)($_POST['id']??0); $material=(int)$_POST['material_id']; $title=trim($_POST['title']); $pass=max(1,min(100,(int)$_POST['passing_score']));
            if($id) db_exec('UPDATE quizzes SET material_id=?,title=?,passing_score=? WHERE id=?',[$material,$title,$pass,$id]);
            else db_exec('INSERT INTO quizzes(material_id,title,passing_score) VALUES(?,?,?)',[$material,$title,$pass]);
            flash('success','Quiz berhasil disimpan.'); redirect('quizzes.php');
        }
        if ($action==='delete_quiz') { db_exec('DELETE FROM quizzes WHERE id=?',[(int)$_POST['id']]); flash('success','Quiz dihapus.'); redirect('quizzes.php'); }
        if ($action==='save_question') {
            $id=(int)($_POST['id']??0); $quiz=(int)$_POST['quiz_id'];
            $params=[$quiz,trim($_POST['question']),trim($_POST['option_a']),trim($_POST['option_b']),trim($_POST['option_c']),trim($_POST['option_d']),strtoupper($_POST['correct_answer'])];
            if($id) db_exec('UPDATE quiz_questions SET quiz_id=?,question=?,option_a=?,option_b=?,option_c=?,option_d=?,correct_answer=? WHERE id=?',[...$params,$id]);
            else db_exec('INSERT INTO quiz_questions(quiz_id,question,option_a,option_b,option_c,option_d,correct_answer) VALUES(?,?,?,?,?,?,?)',$params);
            flash('success','Soal berhasil disimpan.'); redirect('quizzes.php?quiz='.$quiz);
        }
        if ($action==='delete_question') { $quiz=(int)$_POST['quiz_id']; db_exec('DELETE FROM quiz_questions WHERE id=?',[(int)$_POST['id']]); flash('success','Soal dihapus.'); redirect('quizzes.php?quiz='.$quiz); }
    } catch(Throwable $e){$error=$e->getMessage();}
}
$materials=db_all('SELECT id,title FROM materials ORDER BY id');
$quizzes=db_all('SELECT q.*,m.title material_title,(SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id=q.id) question_count FROM quizzes q JOIN materials m ON m.id=q.material_id ORDER BY q.id DESC');
$selected=(int)($_GET['quiz']??($quizzes[0]['id']??0));
$selectedQuiz=$selected?db_one('SELECT q.*,m.title material_title FROM quizzes q JOIN materials m ON m.id=q.material_id WHERE q.id=?',[$selected]):null;
$questions=$selectedQuiz?db_all('SELECT * FROM quiz_questions WHERE quiz_id=? ORDER BY id',[$selected]):[];
include '_head.php'; ?>
<div class="admin-page-head"><div><span class="eyebrow purple">LEARNING MANAGEMENT</span><h1>Quiz & Soal</h1><p class="muted">Admin dapat membuat, mengedit, dan menghapus quiz per materi.</p></div><button class="btn btn-primary" onclick="openModal('quizModal')">+ Tambah quiz</button></div>
<?php if($error): ?><div class="alert error"><?=e($error)?></div><?php endif; ?>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>Quiz</th><th>Materi</th><th>Lulus</th><th>Soal</th><th>Aksi</th></tr></thead><tbody><?php foreach($quizzes as $q): ?><tr><td><b><?=e($q['title'])?></b></td><td><?=e($q['material_title'])?></td><td><?=e($q['passing_score'])?></td><td><?=e($q['question_count'])?></td><td><a class="btn btn-outline btn-sm" href="quizzes.php?quiz=<?=$q['id']?>#questionSection">Kelola soal</a><form method="post" style="display:inline"><?=csrf_field()?><input type="hidden" name="action" value="delete_quiz"><input type="hidden" name="id" value="<?=$q['id']?>"><button class="icon-danger" onclick="return confirm('Hapus quiz dan semua soalnya?')"><i class="fa-solid fa-trash"></i></button></form></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php if($selectedQuiz): ?><section class="panel quiz-question-panel" id="questionSection"><div class="panel-head"><div><span class="eyebrow purple">SOAL</span><h2><?=e($selectedQuiz['title'])?></h2><small><?=e($selectedQuiz['material_title'])?></small></div><button class="btn btn-primary" type="button" onclick="addQuestion()">+ Tambah soal</button></div><div class="table-wrap"><table><thead><tr><th>#</th><th>Pertanyaan</th><th>Jawaban benar</th><th>Aksi</th></tr></thead><tbody><?php foreach($questions as $i=>$q): ?><tr><td><?=($i+1)?></td><td><b><?=e($q['question'])?></b><small>A. <?=e($q['option_a'])?> · B. <?=e($q['option_b'])?> · C. <?=e($q['option_c'])?> · D. <?=e($q['option_d'])?></small></td><td><span class="pill accent"><?=e($q['correct_answer'])?></span></td><td><button class="btn btn-outline btn-sm" type="button" onclick='editQuestion(<?=json_encode($q,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>)'>Edit</button><form method="post" style="display:inline"><?=csrf_field()?><input type="hidden" name="action" value="delete_question"><input type="hidden" name="quiz_id" value="<?=$selectedQuiz['id']?>"><input type="hidden" name="id" value="<?=$q['id']?>"><button class="icon-danger" onclick="return confirm('Hapus soal?')"><i class="fa-solid fa-trash"></i></button></form></td></tr><?php endforeach; ?></tbody></table></div></section><?php endif; ?>
<div class="modal" id="quizModal"><div class="modal-card"><button class="modal-close" onclick="closeModal('quizModal')">×</button><span class="eyebrow purple">QUIZ</span><h2>Tambah quiz</h2><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="save_quiz"><label>Materi<select name="material_id" required><?php foreach($materials as $m): ?><option value="<?=$m['id']?>"><?=e($m['title'])?></option><?php endforeach; ?></select></label><label>Judul<input name="title" required value="Quiz Evaluasi"></label><label>Nilai lulus<input type="number" name="passing_score" min="1" max="100" value="70" required></label><button class="btn btn-primary btn-block">Simpan quiz</button></form></div></div>
<div class="modal question-modal" id="questionModal"><div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="questionModalTitle"><button class="modal-close" type="button" aria-label="Tutup form soal" onclick="closeModal('questionModal')">×</button><span class="eyebrow purple">SOAL QUIZ</span><h2 id="questionModalTitle">Tambah soal</h2><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="save_question"><input type="hidden" name="id" id="q_id" value=""><input type="hidden" name="quiz_id" value="<?=$selectedQuiz['id']??0?>"><label>Pertanyaan<textarea name="question" id="q_question" rows="3" required></textarea></label><div class="two-col"><label>A<input name="option_a" id="q_a" required></label><label>B<input name="option_b" id="q_b" required></label></div><div class="two-col"><label>C<input name="option_c" id="q_c" required></label><label>D<input name="option_d" id="q_d" required></label></div><label>Jawaban benar<select name="correct_answer" id="q_correct"><option>A</option><option>B</option><option>C</option><option>D</option></select></label><button class="btn btn-primary btn-block">Simpan soal</button></form></div></div>
<script>
function addQuestion() {
    document.getElementById('questionModalTitle').textContent = 'Tambah soal';
    ['q_id', 'q_question', 'q_a', 'q_b', 'q_c', 'q_d'].forEach(id => {
        document.getElementById(id).value = '';
    });
    document.getElementById('q_correct').value = 'A';
    openModal('questionModal');
}
function editQuestion(q) {
    document.getElementById('questionModalTitle').textContent = 'Edit soal';
    document.getElementById('q_id').value = q.id;
    document.getElementById('q_question').value = q.question;
    document.getElementById('q_a').value = q.option_a;
    document.getElementById('q_b').value = q.option_b;
    document.getElementById('q_c').value = q.option_c;
    document.getElementById('q_d').value = q.option_d;
    document.getElementById('q_correct').value = q.correct_answer;
    openModal('questionModal');
}
</script>
<?php include '../includes/footer.php'; ?>

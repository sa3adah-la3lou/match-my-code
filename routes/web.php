<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminManageController;
use App\Http\Controllers\AdminStudentController;
use App\Http\Controllers\OpenAIRequestLogController;
use App\Http\Controllers\OptionChoiceController;
use App\Http\Controllers\PersonalityScoreController;
use App\Http\Controllers\PersonalityTestController;
use App\Http\Controllers\ProjectAIController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\SuggestionRequestController;
use Illuminate\Support\Facades\Route;

Route::pattern('project', '[0-9]+');

// مسار آمن وواضح
Route::get('/projects/random', [ProjectAIController::class, 'random'])
    ->name('projects.random')
    ->middleware('checkStudentAuth'); // أو شيل الميدلوير لو بدك التجربة سريعة

Route::resources([
    'students' => StudentController::class,
    'admins' => AdminController::class,
    'tests' => PersonalityTestController::class,
    'questions' => QuestionController::class,
    'options' => OptionChoiceController::class,
    'scores' => PersonalityScoreController::class,
    'requests' => SuggestionRequestController::class,
    'logs' => OpenAIRequestLogController::class,
    'projects' => ProjectController::class,
]);

// ✅ الصفحة الرئيسية
Route::get('/', function () {
    return view('welcome');
});

// ✅ صفحة التسجيل
Route::get('/register', [StudentController::class, 'create'])->name('register.form');
Route::post('/register', [StudentController::class, 'store'])->name('register.submit');

// ✅ صفحة تسجيل الدخول
Route::get('/login', [StudentController::class, 'loginForm'])->name('login.form');
Route::post('/login', [StudentController::class, 'login'])->name('login.submit');

// ✅ تسجيل الخروج
Route::post('/logout', [StudentController::class, 'logout'])->name('logout');

// ✅ لوحة التحكم (محمية بوسيط مخصص checkStudentAuth)
Route::get('/dashboard', [StudentDashboardController::class, 'index'])
    ->name('dashboard')
    ->middleware('checkStudentAuth');

Route::get('/tests/create', [PersonalityTestController::class, 'create'])->name('tests.create');
Route::get('/tests/results/traits', [PersonalityTestController::class, 'showTraitResults'])
    ->name('tests.results.traits');

// صفحة تسجيل الدخول للمشرف
Route::get('/admin/login', [AdminController::class, 'showLoginForm'])->name('admin.login.form');
Route::post('/admin/login', [AdminController::class, 'login'])->name('admin.login.submit');

// تسجيل خروج المشرف
Route::post('/admin/logout', [AdminController::class, 'logout'])->name('admin.logout');

Route::prefix('admin')->middleware(['checkAdminAuth'])->group(function () {
    Route::get('/questions', [QuestionController::class, 'index'])->name('admin.questions.index');
    Route::get('/questions/create', [QuestionController::class, 'create'])->name('admin.questions.create');
    Route::post('/questions', [QuestionController::class, 'store'])->name('admin.questions.store');
    Route::get('/questions/{question}/edit', [QuestionController::class, 'edit'])->name('admin.questions.edit');
    Route::put('/questions/{question}', [QuestionController::class, 'update'])->name('admin.questions.update');
    Route::delete('/questions/{question}', [QuestionController::class, 'destroy'])->name('admin.questions.destroy');
});

// لوحة تحكم المشرف
Route::get('/admin/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard')
    ->middleware('checkAdminAuth');

Route::get('/admin/students', [AdminController::class, 'student'])->name('admin.students')
    ->middleware('checkAdminAuth');

Route::prefix('admin')->middleware(['checkAdminAuth'])->group(function () {
    Route::get('/admins', [AdminManageController::class, 'index'])->name('admin.admins.index');
    Route::get('/admins/create', [AdminManageController::class, 'create'])->name('admin.admins.create');
    Route::post('/admins', [AdminManageController::class, 'store'])->name('admin.admins.store');
    Route::delete('/admins/{admin}', [AdminManageController::class, 'destroy'])->name('admin.admins.destroy');
});

Route::prefix('admin')->middleware(['checkAdminAuth'])->group(function () {
    Route::get('/students', [AdminStudentController::class, 'index'])->name('admin.students.index');
    Route::get('/students/create', [AdminStudentController::class, 'create'])->name('admin.students.create');
    Route::post('/students', [AdminStudentController::class, 'store'])->name('admin.students.store');
    Route::delete('/students/{student}', [AdminStudentController::class, 'destroy'])->name('admin.students.destroy');
});

use App\Http\Controllers\ProjectWizardController;
use App\Http\Controllers\SaveGeneratedProjectController;

Route::get('/projects/wizard', [ProjectWizardController::class, 'create'])
    ->name('projects.wizard'); // صفحة إدخال/عرض الوِزارد (GET)

Route::post('/projects/wizard/store', [ProjectWizardController::class, 'store'])
    ->name('projects.wizard.store'); // حفظ مدخلات الوِزارد (POST)

Route::post('/projects/wizard/regenerate', [ProjectWizardController::class, 'regenerate'])
    ->name('projects.wizard.regenerate'); // توليد فكرة جديدة (POST)

Route::post('/projects/save', [ProjectController::class, 'save'])
    ->name('projects.save'); // حفظ المشروع (POST)

Route::post('/projects/save', [SaveGeneratedProjectController::class, 'store'])->name('projects.save');      // حفظ المشروع

Route::get('/diag/openrouter', function (\App\Services\AI\OpenRouterClient $ai) {
    return response()->json($ai->complete('اكتب {"ok":true} كـ JSON فقط', 'Return JSON only.'));
});

<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\Enrollments\ActivityController;
use App\Http\Controllers\Enrollments\ActivitySuggestionController;
use App\Http\Controllers\Enrollments\CommunityCommentController;
use App\Http\Controllers\Enrollments\GradeEntryController;
use App\Http\Controllers\Enrollments\LessonController;
use App\Http\Controllers\FriendshipController;
use App\Http\Controllers\InstitutionMembershipController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PracticeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ReportCardController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\UserLocationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
Route::get('/subjects/{subject}', [SubjectController::class, 'show'])->name('subjects.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('enrollments', EnrollmentController::class);

    /**
     * Conteúdo da turma lançado pelo próprio estudante. scoped() garante que a
     * aula/atividade/nota pertence à matrícula da URL.
     */
    Route::resource('enrollments.lessons', LessonController::class)->except(['index', 'show'])->scoped();
    Route::resource('enrollments.activities', ActivityController::class)->except(['index', 'show'])->scoped();
    Route::resource('enrollments.grade-entries', GradeEntryController::class)->except(['index', 'show'])->scoped();

    /**
     * Comunidade da matéria (estudantes da mesma instituição cursando a mesma
     * matéria): sugestões de atividades dos colegas, mural e comentários.
     */
    Route::prefix('enrollments/{enrollment}')->name('enrollments.')->group(function () {
        Route::post('/suggestions/{sharedActivity}', [ActivitySuggestionController::class, 'store'])->name('suggestions.store');
        Route::post('/suggestions/{sharedActivity}/dismiss', [ActivitySuggestionController::class, 'dismiss'])->name('suggestions.dismiss');

        Route::post('/comments', [CommunityCommentController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('comments.store');
        Route::post('/activities/{activity}/comments', [CommunityCommentController::class, 'storeForActivity'])
            ->middleware('throttle:30,1')
            ->scopeBindings()
            ->name('activities.comments.store');
    });
    Route::delete('/community-comments/{comment}', [CommunityCommentController::class, 'destroy'])->name('community-comments.destroy');

    Route::get('/agenda', AgendaController::class)->name('agenda');
    Route::post('/agenda/view', [AgendaController::class, 'recordView'])->name('agenda.record-view');
    Route::get('/report-card', ReportCardController::class)->name('report-card');

    Route::get('/practice', [PracticeController::class, 'show'])->name('practice.show');
    Route::post('/practice/{question}', [PracticeController::class, 'store'])->name('practice.store');

    Route::resource('friends', FriendshipController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['friends' => 'friendship'])
        ->whereNumber('friendship');

    Route::controller(MessageController::class)->prefix('messages')->name('messages.')->whereNumber('friend')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{friend}', 'show')->name('show');
        Route::get('/{friend}/poll', 'poll')->name('poll');
        Route::post('/{friend}', 'store')->middleware('throttle:60,1')->name('store');
    });

    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::get('/notifications/{notification}', [NotificationController::class, 'show'])
        ->whereUuid('notification')
        ->name('notifications.show');

    Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('push-subscriptions.store');
    Route::delete('/push-subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push-subscriptions.destroy');

    Route::post('/locations', [UserLocationController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('locations.store');

    Route::post('/institution-memberships', [InstitutionMembershipController::class, 'store'])
        ->name('institution-memberships.store');
    Route::delete('/institution-memberships/{membership}', [InstitutionMembershipController::class, 'destroy'])
        ->whereNumber('membership')
        ->name('institution-memberships.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';

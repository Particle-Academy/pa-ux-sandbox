<?php

use App\Http\Requests\Showcase\QuoteDemoRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use ParticleAcademy\LaravelCourses\Models\Curriculum;
use ParticleAcademy\LaravelCourses\Models\Test as CourseTest;
use ParticleAcademy\LaravelCourses\Models\TestAttempt;
use ParticleAcademy\LaravelCourses\Services\EnrollmentService;
use ParticleAcademy\LaravelCourses\Services\ScoringService;
use Tests\TestCase;

uses(TestCase::class);

it('does not recursively expand placeholders from quote wildcard keys', function () {
    $key = str_repeat(':ATTRIBUTE', 4);
    $query = http_build_query(['models' => [$key => ['invalid']]]);

    $response = $this->getJson('/features/documents/quote?'.$query)->assertUnprocessable();
    $messages = $response->json('errors')['models.'.$key];

    expect($messages)->not->toBeEmpty();
    foreach ($messages as $message) {
        expect(strlen($message))->toBeLessThan(strlen($key) + 100)
            ->and(substr_count($message, $key))->toBe(1);
    }
});

it('rejects invalid quote choices under an empty wildcard key', function () {
    $this->json('GET', '/features/documents/quote', ['models' => ['' => 'not-a-quote-model']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('models.');
});

it('includes non UTF8 query keys when checking distinct quote choices', function () {
    $first = "first\xFF";
    $second = "second\xFF";
    $validator = Validator::make(
        ['models' => [$first => 'fixed', $second => 'fixed']],
        (new QuoteDemoRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->failed()['models.'.$first])->toHaveKey('Distinct')
        ->and($validator->failed()['models.'.$second])->toHaveKey('Distinct');
});

it('still accepts distinct allowed quote choices and rejects ordinary duplicates', function () {
    $this->getJson('/features/documents/quote?'.http_build_query(['models' => ['fixed', 'usage']]))
        ->assertOk();

    $this->getJson('/features/documents/quote?'.http_build_query(['models' => ['fixed', 'fixed']]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['models.0', 'models.1']);
});

/** @return array{User, TestAttempt} */
function advisoryLearnerAttempt(): array
{
    $user = User::factory()->create();
    $curriculum = Curriculum::query()->where('slug', 'fancy-ui')->firstOrFail();
    $enrollment = app(EnrollmentService::class)->enroll($user->id, $curriculum);
    $test = CourseTest::query()->whereIn('course_id', $curriculum->courses()->pluck('courses.id'))->firstOrFail();

    return [$user, app(ScoringService::class)->startAttempt($enrollment, $test)];
}

it('rejects a learner answer whose empty key would skip its question rule', function () {
    [$user, $attempt] = advisoryLearnerAttempt();
    $before = $attempt->fresh()->getAttributes();

    $this->actingAs($user)->postJson('/learn/attempts/'.$attempt->id.'/submit', [
        'answers' => ['' => ['question_id' => 'not-an-integer', 'answer' => ['option_id' => 1]]],
    ])->assertUnprocessable()->assertJsonValidationErrors('answers..question_id');

    expect($attempt->fresh()->getAttributes())->toBe($before)
        ->and($attempt->answers()->count())->toBe(0);
});

it('keeps learner wildcard validation messages bounded by the submitted key', function () {
    [$user, $attempt] = advisoryLearnerAttempt();
    $key = str_repeat(':ATTRIBUTE', 4);

    $response = $this->actingAs($user)->postJson('/learn/attempts/'.$attempt->id.'/submit', [
        'answers' => [$key => ['question_id' => 'not-an-integer']],
    ])->assertUnprocessable();

    $messages = $response->json('errors')['answers.'.$key.'.question_id'];
    expect($messages)->not->toBeEmpty();
    foreach ($messages as $message) {
        expect(strlen($message))->toBeLessThan(strlen($key) + 100)
            ->and(substr_count($message, $key))->toBe(1);
    }
    expect($attempt->answers()->count())->toBe(0);
});

<?php

use App\Models\Category;
use App\Models\Commitment;
use App\Models\DeletedExpense;
use App\Models\Expense;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $this->travelTo('2026-11-08');
    $this->user = User::factory()->create(['email' => 'bridget@example.com']);
    $this->family = $this->user->currentFamily();
    $this->category = asFamily($this->family, fn () => $this->family->categories()->firstOrFail());

    $this->logged = collect();
    Event::listen(MessageLogged::class, fn (MessageLogged $line) => $this->logged->push([
        'level' => $line->level,
        'message' => $line->message,
        'context' => $line->context,
        'shared' => Context::all(),
    ]));
});

/**
 * @return Collection<int, array{level: string, message: string, context: array<string, mixed>, shared: array<string, mixed>}>
 */
function linesFor(string $message): Collection
{
    return test()->logged->where('message', $message)->values();
}

function familyBill(): Commitment
{
    return Commitment::factory()->costing(9000)->create([
        'family_id' => test()->family->id,
        'category_id' => test()->category->id,
        'starts_on' => '2026-11-05',
    ]);
}

function familyExpense(): Expense
{
    return Expense::factory()->create(['family_id' => test()->family->id, 'category_id' => test()->category->id]);
}

test('a change is logged with who made it, for which family and on which request', function () {
    $bill = familyBill();

    $this->actingAs($this->user)->post(route('finances.commitments.archive', $bill));

    $line = linesFor('commitment.archived')->sole();

    expect($line['level'])->toBe('info')
        ->and($line['context'])->toBe(['commitment_id' => $bill->id])
        ->and($line['shared'])->toMatchArray(['user_id' => $this->user->id, 'family_id' => $this->family->id])
        ->and($line['shared']['request_id'])->toBeUuid();
});

test('every change to the family\'s records logs one line naming it', function (string $message, Closure $request) {
    [$method, $url, $data] = $request();

    $this->actingAs($this->user)->{$method}($url, $data)->assertSessionHasNoErrors();

    expect(linesFor($message))->toHaveCount(1)
        ->and(linesFor($message)->first()['level'])->toBe('info');
})->with([
    'record an expense' => ['expense.recorded', fn () => ['post', route('finances.expenses.store'), ['name' => 'Loblaws', 'amount' => '19.99', 'category_id' => test()->category->id, 'paid_on' => '2026-11-07']]],
    'edit an expense' => ['expense.updated', fn () => ['patch', route('finances.expenses.update', familyExpense()), ['name' => 'Costco', 'amount' => '5', 'category_id' => test()->category->id, 'paid_on' => '2026-11-07']]],
    'delete an expense' => ['expense.deleted', fn () => ['delete', route('finances.expenses.destroy', familyExpense()), []]],
    'restore an expense' => ['expense.restored', fn () => ['post', route('finances.deleted-expenses.restore', DeletedExpense::factory()->create(['family_id' => test()->family->id])), []]],
    'add a category' => ['category.created', fn () => ['post', route('categories.store'), ['name' => 'Kids', 'icon' => 'baby', 'colour' => 'rose']]],
    'edit a category' => ['category.updated', fn () => ['patch', route('categories.update', test()->category), ['name' => 'Kids', 'icon' => 'baby', 'colour' => 'rose']]],
    'archive a category' => ['category.archived', fn () => ['post', route('categories.archive', test()->category), []]],
    'unarchive a category' => ['category.unarchived', fn () => ['delete', route('categories.unarchive', Category::factory()->archived()->create(['family_id' => test()->family->id])), []]],
    'add a payment method' => ['payment_method.created', fn () => ['post', route('payment-methods.store'), ['name' => 'TD Visa', 'kind' => 'credit_card', 'last_four' => '']]],
    'edit a payment method' => ['payment_method.updated', fn () => ['patch', route('payment-methods.update', PaymentMethod::factory()->create(['family_id' => test()->family->id])), ['name' => 'TD Visa', 'kind' => 'credit_card', 'last_four' => '']]],
    'archive a payment method' => ['payment_method.archived', fn () => ['post', route('payment-methods.archive', PaymentMethod::factory()->create(['family_id' => test()->family->id])), []]],
    'unarchive a payment method' => ['payment_method.unarchived', fn () => ['delete', route('payment-methods.unarchive', PaymentMethod::factory()->archived()->create(['family_id' => test()->family->id])), []]],
    'add a bill' => ['commitment.created', fn () => ['post', route('finances.commitments.store'), ['name' => 'Netflix', 'amount' => '20.99', 'category_id' => test()->category->id, 'frequency' => 'monthly', 'interval' => 1, 'starts_on' => '2026-11-15']]],
    'edit a bill' => ['commitment.updated', fn () => ['patch', route('finances.commitments.update', familyBill()), ['name' => 'Water', 'category_id' => test()->category->id, 'amount_varies' => '0', 'frequency' => 'monthly', 'interval' => 1, 'starts_on' => '2026-11-05']]],
    'archive a bill' => ['commitment.archived', fn () => ['post', route('finances.commitments.archive', familyBill()), []]],
    'unarchive a bill' => ['commitment.unarchived', fn () => ['delete', route('finances.commitments.unarchive', familyBill()), []]],
    'change a bill\'s amount' => ['commitment.amount_set', fn () => ['put', route('finances.commitments.amounts.update', familyBill()), ['due_on' => '2026-12-05', 'month_amount' => '95']]],
    'edit the family' => ['family.updated', fn () => ['patch', route('family.update'), ['name' => 'The Kumars', 'timezone' => 'America/Vancouver']]],
    'edit the house' => ['house.updated', fn () => ['patch', route('house.update'), ['name' => 'The cottage', 'address' => '']]],
    'edit the profile' => ['profile.updated', fn () => ['patch', route('profile.update'), ['name' => 'Bridget', 'email' => 'bridget@example.com']]],
]);

test('a bill\'s amount change is logged in cents', function () {
    $bill = familyBill();

    $this->actingAs($this->user)
        ->put(route('finances.commitments.amounts.update', $bill), ['due_on' => '2026-12-05', 'onward_amount' => '$1,900', 'month_amount' => '']);

    expect(linesFor('commitment.amount_set')->sole()['context'])->toBe([
        'commitment_id' => $bill->id,
        'due_on' => '2026-12-05',
        'month_amount_cents' => null,
        'onward_amount_cents' => 190000,
    ]);
});

test('refused changes log a warning', function (Closure $request, string $message) {
    [$method, $url, $data] = $request();

    $this->actingAs($this->user)->{$method}($url, $data);

    expect(linesFor($message)->sole()['level'])->toBe('warning');
})->with([
    'archiving the last category' => [function () {
        asFamily(test()->family, fn () => Category::query()->whereKeyNot(test()->category->id)->update(['archived_at' => now()]));

        return ['post', route('categories.archive', test()->category), []];
    }, 'category.archive_refused'],
    'an amount on a date the bill isn\'t due' => [fn () => ['put', route('finances.commitments.amounts.update', familyBill()), ['due_on' => '2026-12-06', 'month_amount' => '95']], 'commitment.amount_refused'],
    'another family\'s record' => [fn () => ['post', route('finances.commitments.archive', Commitment::factory()->create()), []], 'record.not_found'],
]);

test('a failed sign-in logs a warning without the email it tried', function () {
    $this->post(route('login.store'), ['email' => 'bridget@example.com', 'password' => 'wrong-password']);

    $line = linesFor('auth.login_failed')->sole();

    expect($line['level'])->toBe('warning')
        ->and(json_encode($line))->not->toContain('bridget@example.com');
});

test('signing in is logged', function () {
    $this->post(route('login.store'), ['email' => 'bridget@example.com', 'password' => 'password']);

    expect(linesFor('auth.login')->sole()['context'])->toBe(['user_id' => $this->user->id]);
});

test('purging Recently deleted logs how many entries it removed', function () {
    DeletedExpense::factory()->create(['deleted_at' => now()->subDays(DeletedExpense::KEEP_DAYS + 1)]);
    DeletedExpense::factory()->create();

    $this->artisan('model:prune', ['--model' => [DeletedExpense::class]])->assertSuccessful();

    expect(linesFor('records.purged')->sole()['context'])->toBe(['model' => 'DeletedExpense', 'count' => 1]);
});

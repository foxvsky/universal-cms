<?php
use App\Models\OutboxEntry;
use App\Cms\Core\Outbox;
use Illuminate\Support\Facades\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
uses(RefreshDatabase::class);

class TestOutboxEvent {
    public function __construct(public string $message){}
}

it('queues and works outbox events',function(){
    Event::fake();
    $outbox=app(Outbox::class);
    $id=$outbox->queue('TestOutboxEvent',['hello']);
    $entry=OutboxEntry::find($id);
    expect($entry->status)->toBe('pending');
    $outbox->work();
    Event::assertDispatched(TestOutboxEvent::class,fn($e)=>$e->message==='hello');
    expect(OutboxEntry::where('status','done')->count())->toBe(1);
});

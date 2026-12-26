<?php
namespace App\Cms\Core;
use App\Models\OutboxEntry;
final class Outbox {
    public function queue(string $event,array $payload=[]):int{
        $entry=OutboxEntry::create(['event'=>$event,'payload'=>$payload,'status'=>'pending']);
        return $entry->id;
    }
    public function work(int $limit=50):int{
        $entries=OutboxEntry::where('status','pending')->orderBy('id')->limit($limit)->get();
        $done=0;
        foreach($entries as $entry){
            try{
                $class=$entry->event;
                if(!class_exists($class))throw new \RuntimeException('Unknown event class: '.$class);
                $instance=new $class(...$entry->payload);
                event($instance);
                $entry->status='done';
                $entry->save();
                $done++;
            }catch(\Throwable $e){
                $entry->attempts=$entry->attempts+1;
                $entry->last_attempt_at=now();
                $entry->save();
            }
        }
        return $done;
    }
}

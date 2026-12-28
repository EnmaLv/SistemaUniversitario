<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;

    public function __construct($message)
    {
        $this->message = $message;
    }

    public function broadcastAs(): string
    {
        return 'MessageSent';
    }

    public function broadcastOn(): array
    {
        $conversation = \Illuminate\Support\Facades\DB::table('conversations')
            ->where('id', $this->message->conversation_id)
            ->first();

        if (!$conversation) {
            return [new PrivateChannel('chat.' . $this->message->conversation_id)];
        }

        if (!empty($conversation->es_grupo)) {
            $canales = [new PrivateChannel('chat.' . $this->message->conversation_id)];
            try {
                $miembros = \Illuminate\Support\Facades\DB::table('conversation_participants')
                    ->where('conversation_id', $this->message->conversation_id)
                    ->where('use_id', '!=', $this->message->sender_id)
                    ->pluck('use_id');
                foreach ($miembros as $miembroId) {
                    \App\Models\Usuario::olvidarCacheMensajesNoLeidos((int) $miembroId);
                    $canales[] = new PrivateChannel('App.Models.Usuario.' . $miembroId);
                }
            } catch (\Throwable $e) {
                // Ignorar si la tabla o partición no está disponible
            }
            return $canales;
        }

        $recipientId = ((int)$conversation->user_one_id === (int)$this->message->sender_id)
            ? $conversation->user_two_id
            : $conversation->user_one_id;

        \App\Models\Usuario::olvidarCacheMensajesNoLeidos((int) $recipientId);

        return [
            new PrivateChannel('chat.' . $this->message->conversation_id),
            new PrivateChannel('App.Models.Usuario.' . $recipientId),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->message->id,
            'body' => $this->message->body,
            'sender_id' => $this->message->sender_id,
            'time' => \Carbon\Carbon::parse($this->message->created_at)->format('h:i A'),
            'conversation_id' => $this->message->conversation_id
        ];
    }
}

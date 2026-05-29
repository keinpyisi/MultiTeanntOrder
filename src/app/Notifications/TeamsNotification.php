<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\MicrosoftTeams\MicrosoftTeamsChannel;
use NotificationChannels\MicrosoftTeams\MicrosoftTeamsMessage;

/**
 * Class TeamsNotification
 *
 * Sends a notification message to Microsoft Teams using a webhook channel.
 */
class TeamsNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @var string Title of the message
     */
    private string $title;

    /**
     * @var string Content/message body
     */
    private string $message;

    /**
     * @var string|null Optional URL to attach as an action button
     */
    private ?string $actionUrl;

    /**
     * @var string|null Optional button label
     */
    private ?string $actionText;

    /**
     * Create a new notification instance.
     *
     * @param  string  $title  The title shown in the Teams card
     * @param  string  $message  The message content/body
     * @param  string|null  $actionUrl  Optional action URL for a button
     * @param  string|null  $actionText  Optional text label for the action button
     */
    public function __construct(string $title, string $message, ?string $actionUrl = null, ?string $actionText = null)
    {
        $this->title = $title;
        $this->message = $message;
        $this->actionUrl = $actionUrl;
        $this->actionText = $actionText;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  object  $notifiable  The notifiable entity (usually a user)
     * @return array<int, string> The list of channels to deliver via
     */
    public function via(object $notifiable): array
    {
        return [MicrosoftTeamsChannel::class];
    }

    /**
     * Get the Microsoft Teams representation of the notification.
     *
     * @param  object  $notifiable  The notifiable entity
     * @return MicrosoftTeamsMessage The Teams message to send
     */
    public function toMicrosoftTeams(object $notifiable): MicrosoftTeamsMessage
    {
        $message = MicrosoftTeamsMessage::create()->title($this->title)->content($this->message);

        if ($this->actionUrl && $this->actionText) {
            $message->button($this->actionText, $this->actionUrl);
        }

        return $message;
    }

    /**
     * Get the array representation of the notification (for logging/DB, etc.).
     *
     * @param  object  $notifiable  The notifiable entity
     * @return array<string, mixed> An array representation of the notification
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'action_url' => $this->actionUrl,
            'action_text' => $this->actionText,
        ];
    }
}

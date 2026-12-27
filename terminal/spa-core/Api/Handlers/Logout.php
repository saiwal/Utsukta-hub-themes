<?php
namespace Utsukta\SpaCore\Api\Handlers;

use Utsukta\SpaCore\Api\Response;

class Logout
{
    public function post(): void
    {
        // No local-channel requirement: remote (OWA) visitors must be able
        // to log out too, and they have no local_channel().
        Csrf::validate();

        // call_hooks() takes $data by reference — must be a variable
        $args = ['channel_id' => \local_channel()];
        \call_hooks('logging_out', $args);

        // Someone running this channel as its delegate isn't leaving: they get
        // the session back that they came with.
        $returned = !empty($_SESSION['delegate']) && !empty($_SESSION['delegate_push']);
        if ($returned) {
            $_SESSION = $_SESSION['delegate_push'];
        } else {
            \App::$session->nuke();
        }

        Response::send(['success' => true, 'returned' => $returned]);
    }
}

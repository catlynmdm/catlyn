<?php

namespace App\MessageHandler;

use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

class SyncHandler implements MessageHandlerInterface, \Countable
{
    public function count(): int
    {
        return 0;
    }
}
-----
<?php

namespace App\MessageHandler;

use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

#[\Symfony\Component\Messenger\Attribute\AsMessageHandler]
class SyncHandler implements \Countable
{
    public function count(): int
    {
        return 0;
    }
}

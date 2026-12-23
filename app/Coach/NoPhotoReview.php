<?php

namespace App\Coach;

use RuntimeException;

/** These photos get no review. The message is kind and doesn't say why, because a guess about health could hurt. */
class NoPhotoReview extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(__('There is no review for these photos. An estimate wouldn\'t help you here, and a photo says little about how you are doing. If you ever worry about eating, your weight or your health, a doctor is a good person to talk to.'));
    }
}

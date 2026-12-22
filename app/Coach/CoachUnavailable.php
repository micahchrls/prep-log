<?php

namespace App\Coach;

use RuntimeException;

/** The coach can't answer. The message is written for the person. */
class CoachUnavailable extends RuntimeException {}

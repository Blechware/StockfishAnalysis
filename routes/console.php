<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('chess:prune')->daily();

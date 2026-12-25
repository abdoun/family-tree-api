<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('users:prune-inactive-supers')->daily();

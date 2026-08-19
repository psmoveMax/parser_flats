<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('listings:parse')->everyFifteenMinutes()->withoutOverlapping(20);

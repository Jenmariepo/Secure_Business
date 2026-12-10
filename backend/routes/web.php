<?php

use Illuminate\Support\Facades\Route;

// Serve the validation UI from the same host as the API to avoid local CORS setup.
Route::redirect('/', '/securebusiness/');

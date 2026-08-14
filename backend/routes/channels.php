<?php
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
Broadcast::channel('bfp.operations', fn (User $user) => $user->isBfpOperationalUser());
Broadcast::channel('user.{userId}', fn (User $user, int $userId) => $user->id === $userId);

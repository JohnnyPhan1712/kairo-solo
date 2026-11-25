<?php

namespace App\Services;

use RuntimeException;

/** 2026-11-26: Google đã thu hồi quyền (invalid_grant); người dùng phải kết nối lại Google Meet. */
class ReconnectNeeded extends RuntimeException {}

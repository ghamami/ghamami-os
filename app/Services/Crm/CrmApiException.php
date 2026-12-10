<?php

namespace App\Services\Crm;

use RuntimeException;

/** خطای ارتباط با API سی‌آرام؛ پیام آن هرگز شامل کلید یا توکن نیست. */
class CrmApiException extends RuntimeException {}

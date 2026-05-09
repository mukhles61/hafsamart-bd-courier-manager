<?php

namespace Khairulkabir\Steadfast\Enums;

use Botble\Base\Supports\Enum;

/**
 * @method static SteadfastDeliveryStatusEnum PENDING()
 * @method static SteadfastDeliveryStatusEnum DELIVERED()
 * @method static SteadfastDeliveryStatusEnum PARTIAL_DELIVERED()
 * @method static SteadfastDeliveryStatusEnum CANCELLED()
 * @method static SteadfastDeliveryStatusEnum UNKNOWN()
 * @method static SteadfastDeliveryStatusEnum ERROR()
 */
class SteadfastDeliveryStatusEnum extends Enum
{
    public const PENDING = 'pending';

    public const DELIVERED = 'delivered';

    public const PARTIAL_DELIVERED = 'partial_delivered';

    public const CANCELLED = 'cancelled';

    public const UNKNOWN = 'unknown';

    public const ERROR = 'error';

    public static $langPath = 'plugins/steadfast::steadfast.delivery_statuses';
}


<?php

namespace Khairulkabir\Steadfast\Enums;

use Botble\Base\Supports\Enum;

/**
 * @method static SteadfastDeliveryStatusEnum PENDING()
 * @method static SteadfastDeliveryStatusEnum IN_REVIEW()
 * @method static SteadfastDeliveryStatusEnum HOLD()
 * @method static SteadfastDeliveryStatusEnum DELIVERED_APPROVAL_PENDING()
 * @method static SteadfastDeliveryStatusEnum PARTIAL_DELIVERED_APPROVAL_PENDING()
 * @method static SteadfastDeliveryStatusEnum CANCELLED_APPROVAL_PENDING()
 * @method static SteadfastDeliveryStatusEnum UNKNOWN_APPROVAL_PENDING()
 * @method static SteadfastDeliveryStatusEnum DELIVERED()
 * @method static SteadfastDeliveryStatusEnum PARTIAL_DELIVERED()
 * @method static SteadfastDeliveryStatusEnum CANCELLED()
 * @method static SteadfastDeliveryStatusEnum UNKNOWN()
 * @method static SteadfastDeliveryStatusEnum ERROR()
 */
class SteadfastDeliveryStatusEnum extends Enum
{
    public const PENDING = 'pending';

    public const IN_REVIEW = 'in_review';

    public const HOLD = 'hold';

    public const DELIVERED_APPROVAL_PENDING = 'delivered_approval_pending';

    public const PARTIAL_DELIVERED_APPROVAL_PENDING = 'partial_delivered_approval_pending';

    public const CANCELLED_APPROVAL_PENDING = 'cancelled_approval_pending';

    public const UNKNOWN_APPROVAL_PENDING = 'unknown_approval_pending';

    public const DELIVERED = 'delivered';

    public const PARTIAL_DELIVERED = 'partial_delivered';

    public const CANCELLED = 'cancelled';

    public const UNKNOWN = 'unknown';

    public const ERROR = 'error';

    public static $langPath = 'plugins/steadfast::steadfast.delivery_statuses';
}

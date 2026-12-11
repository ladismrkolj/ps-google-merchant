<?php

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 1.0.6: the feed id (g:id / offerId) is now the product or variant reference
 * (see GmcFeedManager\Service\OfferId), identical to the item_id sent by
 * ps_ga4_datalayer.
 *
 * Nothing to migrate. If the Content API sync was used with the old
 * "<id_product>_<id_product_attribute>" ids, the next push creates the items
 * under their new ids; delete the old ones in Merchant Center.
 */
function upgrade_module_1_0_6(Module $module): bool
{
    return true;
}

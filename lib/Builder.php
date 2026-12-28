<?php

namespace FriendsOfREDAXO\Builder;

/**
 * Version information of the builder API.
 *
 * Addons that build on builder can pin the API in their package.yml (requires builder ^2.0) or check
 * `Builder::API` at runtime. The number only changes on breaking changes of the public classes
 * (Element\*, Content\*, Core\*, the field API and the documented extension points).
 */
final class Builder
{
    /** Version of the public PHP API (2 = builder 2.x) */
    public const API = 2;

    /** Version of the stored block format, see Content\BlockData */
    public const DATA_FORMAT = 2;
}

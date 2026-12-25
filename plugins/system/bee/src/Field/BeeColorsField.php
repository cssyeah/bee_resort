<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Field;

\defined('_JEXEC') or die;

/**
 * Palette (light / dark) and color roles.
 */
class BeeColorsField extends BeeComponentField
{
    protected $type = 'BeeColors';

    protected string $tag = 'bee-colors';
}

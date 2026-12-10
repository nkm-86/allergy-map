<?php
// Local SVG icons. Fixed names prevent user-controlled paths or markup.
function appIcon(string $name): string {
    global $allergenMaster;
    if (isset($allergenMaster[$name])) {
        $path = $allergenMaster[$name]['coverage_icon'];
        return '<span class="ui-icon icon-' . $name . '" aria-hidden="true" style="mask-image:url(' . $path . ')"></span>';
    }
    $allowed=['home','map','map-pin','search','external-link','arrow-left','arrow-right','locate','file-text'];
    if (!in_array($name,$allowed,true)) return '';
    return '<span class="ui-icon icon-'.$name.'" aria-hidden="true"></span>';
}

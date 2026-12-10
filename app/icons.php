<?php
// Local SVG icons. Fixed names prevent user-controlled paths or markup.
function appIcon(string $name): string {
    $allowed=['egg','milk','wheat','peanut','shrimp','crab','buckwheat','walnut','home','map','map-pin','search','external-link','arrow-left','arrow-right','locate','file-text'];
    if (!in_array($name,$allowed,true)) return '';
    return '<span class="ui-icon icon-'.$name.'" aria-hidden="true"></span>';
}

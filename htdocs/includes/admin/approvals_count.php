<?php
/** Waiting-events badge in the admin nav. Expects $pendingReviews. */
if ($pendingReviews > 0): ?> <span class="nav-count"><?= e($pendingReviews) ?><span class="visually-hidden"> waiting</span></span><?php endif;

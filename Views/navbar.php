<!-- Navbar -->
<?php if (!empty($session['logged_in']) && !empty($session['is_superuser'])) : ?>
    <?php $regionLinks = [
        '/region/active-us' => 'Active US Regions',
        '/region/active-international' => 'Active International Regions',
        '/region/all' => 'All Regions',
    ]; ?>
    <style>
        .w3-dropdown-hover.region-menu:focus-within > .w3-dropdown-content,
        .region-submenu:hover > .region-options,
        .region-submenu:focus-within > .region-options { display: block; }
        .region-submenu .region-options { display: none; padding-left: 1em; }
        .region-menu .w3-dropdown-content { white-space: nowrap; width: max-content; }
        .w3-right .region-menu .w3-dropdown-content { transform: translateX(calc(-100% + 5em)); }
    </style>
<?php endif; ?>
<div class="w3-bar w3-white w3-wide w3-padding">
    <div class="w3-dropdown-hover region-menu">
        <button class="w3-bar-item w3-button w3-white"><i class="fa fa-bars w3-xlarge"></i></button>
        <div class="w3-dropdown-content w3-bar-block w3-border">
            <?php if ($session['logged_in'] == 1) : ?>
                <a href="/events" class="w3-bar-item w3-button">My Events</a>
                <?php if ($session['is_superuser']) : ?>
                    <div class="region-submenu">
                        <button type="button" class="w3-bar-item w3-button">My Region <i class="fas fa-caret-down"></i></button>
                        <div class="region-options w3-bar-block w3-light-grey">
                            <?php foreach ($regionLinks as $url => $label) : ?>
                                <a href="<?= $url ?>" class="w3-bar-item w3-button"><?= $label ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else : ?>
                    <a href="/region" class="w3-bar-item w3-button">My Region</a>
                <?php endif; ?>
                <a href="/profile/edit/<?= (int) $session['user_id'] ?>" class="w3-bar-item w3-button">My Profile</a>
                <a href="/profile" class="w3-bar-item w3-button">Regional Users</a>
                <?php if (trim($generalContactTitle ?? '') !== '') : ?>
                    <a href="/contact" class="w3-bar-item w3-button"><?= esc($generalContactTitle) ?></a>
                <?php endif; ?>
                <?php if ($session['is_superuser']) : ?>
                    <a href="https://randonneuring.org/phpmyadmin/index.php" class="w3-bar-item w3-button">phpMyAdmin</a>
                <?php endif; ?>

                <a href="/logout" class="w3-bar-item w3-button">Log Out</a>
            <?php else : ?>
                <a href="/login" class="w3-bar-item w3-button">Log In</a>
            <?php endif; ?>
            <a href="/about" class="w3-bar-item w3-button">Documentation</a>
        </div>
    </div>


    <a href="/" class="w3-bar-item w3-button"><b>Randonneuring</b>.org</a>
    <!-- Float links to the right. -->
    <div class="w3-right">

        <?php if ($session['logged_in'] == 1) : ?>
            <?php if ($session['is_superuser']) : ?>
                <a href="/settings" title="Settings" aria-label="Settings" class="w3-bar-item w3-button"><i class="fa-solid fa-gear"></i></a>
                <i title="SuperUser" class="w3-bar-item w3-red fa-brands fa-superpowers"></i>
            <?php endif; ?>

            <span style="font-style: italic;" class="w3-bar-item w3-hide-small w3-medium "><?= $session['first_last'] ?></span>
            <a href="/profile" title="Regional Users" class="w3-bar-item w3-button"><i class="fa fa-user"></i></a>
            <?php if ($session['is_superuser']) : ?>
                <div class="w3-dropdown-hover region-menu">
                    <button type="button" title="Region" aria-label="Region" class="w3-bar-item w3-button w3-white"><i class="fas fa-map"></i>&nbsp;»</button>
                    <div class="w3-dropdown-content w3-bar-block w3-border">
                        <?php foreach ($regionLinks as $url => $label) : ?>
                            <a href="<?= $url ?>" class="w3-bar-item w3-button"><?= $label ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else : ?>
                <a href="/region" title="Region" class="w3-bar-item w3-button"><i class="fas fa-map"></i></a>
            <?php endif; ?>

            <div class="w3-dropdown-hover">

                <button class="w3-bar-item w3-button w3-white"><i class="fas fa-biking"></i>&nbsp;»</button>
                <div class="w3-dropdown-content w3-bar-block w3-border">

                <a href="/events/future" class="w3-bar-item w3-button">Future Events</a>
                <a href="/events/past" class="w3-bar-item w3-button">Past Events</a>
                <!-- <a href="/events" title="Events" class="w3-bar-item w3-button"><i class="fas fa-biking"></i>»</a> -->

                </div>
            </div>

            <a href="/logout" title="Log Out" class="w3-bar-item w3-hide-small">Log Out</a>
        <?php else : ?>
            <a href="/login" title="Log In" class="w3-bar-item w3-hide-small">Log In</a>
        <?php endif; ?>

        <!-- <?= print_r($session, true); ?>  -->

    </div>
</div>

<?=$navbar_suffix ?? ''?>

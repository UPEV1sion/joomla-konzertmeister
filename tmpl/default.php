<?php
/*
Copyright (C) 2026 Emanuel Schäffer

This program is free software; you can redistribute it and/or
modify it under the terms of the GNU General Public License
as published by the Free Software Foundation; either version 2
of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program; if not, see
<https://www.gnu.org/licenses/>.
*/

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

$show = $params->get('show', 'upcoming');

$icsEsc = static fn ($s) => str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\\;', '\\,', '\\n', '\\n', ''], (string) $s);

$sections = [];
if ($show === 'upcoming' || $show === 'both' || $show === 'year') {
    $sections[] = [Text::_('MOD_KONZERTMEISTER_SECTION_UPCOMING'), $events, true];
}
if ($show === 'past' || $show === 'both') {
    $sections[] = [Text::_('MOD_KONZERTMEISTER_SECTION_PAST'), $pastEvents, false];
}
?>
<style>
.km-events .km-past { opacity: .5; }
.km-events .km-past strong { font-weight: normal; }
</style>
<?php foreach ($sections as [$title, $list, $withCal]) : ?>
    <?php if ($show === 'both') : ?>
        <h3><?php echo htmlspecialchars($title, ENT_QUOTES); ?></h3>
    <?php endif; ?>

    <?php if (empty($list)) : ?>
        <p><?php echo Text::_('MOD_KONZERTMEISTER_NO_EVENTS'); ?></p>
    <?php else : ?>
    <ul class="km-events list-unstyled">
    <?php foreach ($list as $e) :
        $allDay  = !empty($e->timeUndefined);
        $startTs = strtotime($e->start);
        $endTs   = !empty($e->end) ? strtotime($e->end) : $startTs + 7200;
        $cal     = $withCal && $startTs >= time() - 86400;
        $format  = $allDay ? 'D, d.m.Y' : 'D, d.m.Y H:i';
        $name    = (string) ($e->name ?? '');
        $locName = (string) ($e->location->name ?? '');
        $locFull = (string) ($e->location->formattedAddress ?? $locName);
        $url     = (string) ($e->publicSharingUrl ?? '');
        $isPast  = $allDay ? $startTs < strtotime('today') : $endTs < time();

        if ($cal) {
            if ($allDay) {
                $day     = substr($e->start, 0, 10);
                $d1      = str_replace('-', '', $day);
                $d2      = (new \DateTime($day))->modify('+1 day')->format('Ymd');
                $dtStart = 'DTSTART;VALUE=DATE:' . $d1;
                $dtEnd   = 'DTEND;VALUE=DATE:' . $d2;
                $gDates  = $d1 . '/' . $d2;
            } else {
                $s       = gmdate('Ymd\THis\Z', $startTs);
                $en      = gmdate('Ymd\THis\Z', $endTs);
                $dtStart = 'DTSTART:' . $s;
                $dtEnd   = 'DTEND:' . $en;
                $gDates  = $s . '/' . $en;
            }

            $ics = implode("\r\n", array_filter([
                'BEGIN:VCALENDAR',
                'VERSION:2.0',
                'PRODID:-//' . $icsEsc(Text::_('MOD_KONZERTMEISTER_ICS_PRODID')) . '//DE',
                'BEGIN:VEVENT',
                'UID:km-' . ($e->id ?? $startTs) . '@konzertmeister',
                'DTSTAMP:' . gmdate('Ymd\THis\Z'),
                $dtStart,
                $dtEnd,
                'SUMMARY:' . $icsEsc($name),
                $locFull !== '' ? 'LOCATION:' . $icsEsc($locFull) : null,
                $url !== '' ? 'URL:' . $url : null,
                'END:VEVENT',
                'END:VCALENDAR',
            ])) . "\r\n";

            $gUrl = 'https://calendar.google.com/calendar/render?action=TEMPLATE'
                . '&text=' . rawurlencode($name)
                . '&dates=' . $gDates
                . ($locFull !== '' ? '&location=' . rawurlencode($locFull) : '');
        }
    ?>
        <li class="mb-3<?php echo $isPast ? ' km-past' : ''; ?>">
            <strong><?php echo htmlspecialchars($name, ENT_QUOTES); ?></strong><br>
            <?php echo HTMLHelper::_('date', $e->start, $format); ?>
            <?php if ($locName !== '') : ?>
                · <?php echo htmlspecialchars($locName, ENT_QUOTES); ?>
            <?php endif; ?>

            <?php if ($cal) : ?>
                <br>
                <button type="button" class="btn btn-sm btn-outline-secondary km-ics"
                        data-ics="<?php echo htmlspecialchars(rawurlencode($ics), ENT_QUOTES); ?>"
                        data-filename="termin-<?php echo (int) ($e->id ?? $startTs); ?>.ics">
                    <?php echo Text::_('MOD_KONZERTMEISTER_SAVE_ICS'); ?>
                </button>
                <a class="btn btn-sm btn-outline-secondary" href="<?php echo htmlspecialchars($gUrl, ENT_QUOTES); ?>"
                   target="_blank" rel="noopener"><?php echo Text::_('MOD_KONZERTMEISTER_GOOGLE_CALENDAR'); ?></a>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
    </ul>
    <?php endif; ?>
<?php endforeach; ?>

<script>
if (!window.kmIcsInit) {
    window.kmIcsInit = true;
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest('.km-ics');
        if (!btn) { return; }
        var blob = new Blob([decodeURIComponent(btn.dataset.ics)], {type: 'text/calendar;charset=utf-8'});
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = btn.dataset.filename || 'termin.ics';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    });
}
</script>

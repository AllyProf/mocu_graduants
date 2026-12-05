{{--
	Programme meta line for people lists.
	When short code equals study level (e.g. PhD), show: PhD · Doctor of Philosophy
	Otherwise: SHORT · Study Level [· Year]
--}}
@php
	$progShort = trim((string) ($programmeShort ?? $row->programme_short ?? ''));
	$progLevel = trim((string) ($studyLevel ?? $row->study_level ?? ''));
	$progName = trim((string) ($programme ?? $row->programme ?? ''));
	$year = trim((string) ($yearOfStudy ?? $row->year_of_study ?? ''));

	if ($progShort !== '' && strcasecmp($progShort, $progLevel) === 0 && $progName !== '') {
		$progMeta = $progShort.' · '.$progName;
	} else {
		$progMeta = $progShort;
		if ($progLevel !== '') {
			$progMeta .= ($progMeta !== '' ? ' · ' : '').$progLevel;
		}
	}
	if ($year !== '' && ! empty($showYear)) {
		$progMeta .= ($progMeta !== '' ? ' · ' : '').$year;
	}
@endphp
<span class="{{ $metaClass ?? 'sg-people-meta' }}">{{ $progMeta }}</span>

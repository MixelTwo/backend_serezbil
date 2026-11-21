<?php

function str_rem_end(string $str, string $end)
{
	if (str_ends_with($str, $end)) {
		return substr($str, 0, -strlen($end));
	}
	return $str;
}

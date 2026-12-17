<?php

declare(strict_types=1);

namespace Refah\Beta\Security;

final class RateLimiter {

	public function allow( string $bucket, int $max, int $window_seconds ): bool {
		$key   = 'rfb_rl_' . md5( $bucket );
		$entry = get_transient( $key );

		if ( ! is_array( $entry ) || ! isset( $entry['count'], $entry['reset'] ) ) {
			set_transient( $key, array( 'count' => 1, 'reset' => time() + $window_seconds ), $window_seconds );

			return true;
		}

		if ( time() > (int) $entry['reset'] ) {
			set_transient( $key, array( 'count' => 1, 'reset' => time() + $window_seconds ), $window_seconds );

			return true;
		}

		if ( (int) $entry['count'] >= $max ) {
			return false;
		}

		$entry['count'] = (int) $entry['count'] + 1;
		set_transient( $key, $entry, max( 1, (int) $entry['reset'] - time() ) );

		return true;
	}
}
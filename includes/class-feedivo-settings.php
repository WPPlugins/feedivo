<?php
/**
 * Typed access to the plugin's options. All options are stored with
 * autoload=off — none of them are needed on every request.
 *
 * A site can bind several Feedivo connections at once. Each carries its own
 * bearer token, so the connection is a map keyed by the connection UUID:
 *   feedivo_integrations = [ uuid => { token, name, status, connected_at, last_error } ]
 * status: 'active', 'paused' (by the owner's Feedivo plan) or 'error' (token
 * rotated/revoked/deleted → needs a new handshake).
 *
 * @package Feedivo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Feedivo_Settings {

	const OPT_INTEGRATIONS = 'feedivo_integrations';
	const OPT_SYNC_STATE   = 'feedivo_sync_state';
	const OPT_LAST_SYNC    = 'feedivo_last_sync';

	/**
	 * @return array<string, array{token:string, name:string, status:string, connected_at:int, last_error:string}>
	 */
	public static function integrations() {
		$value = get_option( self::OPT_INTEGRATIONS, array() );
		return is_array( $value ) ? $value : array();
	}

	/**
	 * @param array<string, array> $integrations
	 */
	public static function set_integrations( array $integrations ) {
		self::set( self::OPT_INTEGRATIONS, $integrations );
	}

	/**
	 * Add or replace one connection (e.g. after a (re-)bind).
	 *
	 * @param string $uuid Connection UUID.
	 * @param array  $data { token, name, status, ... }.
	 */
	public static function add_integration( string $uuid, array $data ) {
		if ( '' === $uuid ) {
			return;
		}
		$all          = self::integrations();
		$all[ $uuid ] = array_merge(
			array(
				'token'        => '',
				'name'         => '',
				'status'       => 'active',
				'connected_at' => time(),
				'last_error'   => '',
			),
			$all[ $uuid ] ?? array(),
			$data
		);
		self::set_integrations( $all );
	}

	public static function remove_integration( string $uuid ) {
		$all = self::integrations();
		unset( $all[ $uuid ] );
		self::set_integrations( $all );
	}

	/**
	 * @param string $uuid Connection UUID.
	 * @return array Single entry (empty array when unknown).
	 */
	public static function integration( string $uuid ) {
		$all = self::integrations();
		return isset( $all[ $uuid ] ) && is_array( $all[ $uuid ] ) ? $all[ $uuid ] : array();
	}

	/**
	 * Tokens of all bound connections.
	 *
	 * @return array<string, string> uuid => token (empty tokens skipped).
	 */
	public static function tokens() {
		$tokens = array();
		foreach ( self::integrations() as $uuid => $row ) {
			if ( '' !== (string) ( $row['token'] ?? '' ) ) {
				$tokens[ $uuid ] = (string) $row['token'];
			}
		}
		return $tokens;
	}

	public static function is_connected() {
		return array() !== self::tokens();
	}

	/**
	 * Set a connection's connection status: 'active', 'paused' (by the
	 * owner's Feedivo plan) or 'error' (token revoked/deleted — needs a new
	 * handshake). No-op when nothing changes.
	 *
	 * @param string $uuid    Connection UUID.
	 * @param string $status  active|paused|error.
	 * @param string $message Last error message ('' clears it).
	 */
	public static function set_status( string $uuid, string $status, string $message = '' ) {
		$all = self::integrations();
		if ( ! isset( $all[ $uuid ] ) ) {
			return;
		}
		if ( ( $all[ $uuid ]['status'] ?? '' ) === $status && ( $all[ $uuid ]['last_error'] ?? '' ) === $message ) {
			return;
		}
		$all[ $uuid ]['status']     = $status;
		$all[ $uuid ]['last_error'] = $message;
		self::set_integrations( $all );
	}

	/**
	 * Record a transient failure without touching the status — a network blip
	 * must not flag a healthy connection as broken.
	 *
	 * @param string $uuid    Connection UUID.
	 * @param string $message Error message.
	 */
	public static function note_error( string $uuid, string $message ) {
		$all = self::integrations();
		if ( isset( $all[ $uuid ] ) && ( $all[ $uuid ]['last_error'] ?? '' ) !== $message ) {
			$all[ $uuid ]['last_error'] = $message;
			self::set_integrations( $all );
		}
	}

	/** True when at least one bound connection needs a reconnect. */
	public static function has_errors() {
		foreach ( self::integrations() as $row ) {
			if ( 'error' === ( $row['status'] ?? 'active' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @return array Sync engine state (see Feedivo_Sync for the shape).
	 */
	public static function sync_state() {
		$value = get_option( self::OPT_SYNC_STATE, array() );
		return is_array( $value ) ? $value : array();
	}

	public static function set_sync_state( array $state ) {
		self::set( self::OPT_SYNC_STATE, $state );
	}

	/**
	 * @return array{finished_at?:int, posts_synced?:int, errors?:array}
	 */
	public static function last_sync() {
		$value = get_option( self::OPT_LAST_SYNC, array() );
		return is_array( $value ) ? $value : array();
	}

	public static function set_last_sync( array $summary ) {
		self::set( self::OPT_LAST_SYNC, $summary );
	}

	/**
	 * Forget the whole connection (all tokens + sync state). Content removal is
	 * the caller's job (the purge phase).
	 */
	public static function disconnect() {
		delete_option( self::OPT_INTEGRATIONS );
		delete_option( self::OPT_SYNC_STATE );
	}

	/**
	 * ⚠ update_option() keeps an existing autoload flag — create with
	 * autoload=off first.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  Option value.
	 */
	private static function set( string $option, $value ) {
		if ( false === get_option( $option, false ) ) {
			add_option( $option, $value, '', 'no' );
			return;
		}
		update_option( $option, $value, false );
	}
}

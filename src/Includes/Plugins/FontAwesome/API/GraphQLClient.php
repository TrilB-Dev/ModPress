<?php
/**
 * GraphQL client for FontAwesome API.
 *
 * @package ModPress
 * @subpackage Includes\Plugins\FontAwesome\API
 * @since 1.0.0
 */
//prettier-ignore
namespace ModPress\Includes\Plugins\FontAwesome\API;
use ModPress\Includes\Plugins\FontAwesome\Includes\Settings\Settings;
use WP_Error;

final class GraphQLClient {
    /**
     * GraphQL client for FontAwesome API.
     *
     * @since 1.0.0
     */
    private const API_ENDPOINT='https://api.fontawesome.com';
    /**
     * Token endpoint for FontAwesome API.
     *
     * @since 1.0.0
     */
    private const TOKEN_ENDPOINT='https://api.fontawesome.com/token';
    /**
     * Transient key for storing the access token.
     *
     * @since 1.0.0
     */
    private const TOKEN_TRANSIENT='modpress_fontawesome_access_token';
    /**
     * Query the FontAwesome GraphQL API.
     *
     * @param string $query The GraphQL query.
     * @param array $variables The query variables.
     * @param bool $authenticate Whether to include the access token.
     * @return array|WP_Error The response data or WP_Error on failure.
     * @since 1.0.0
     */
    public function query( string $query, array $variables=array(), bool $authenticate=false ) {
        $headers=array( 
            'Content-Type'=>'application/json',
            'Accept'=>'application/json' 
        );
        if ( $authenticate ) { 
            $token=$this->access_token(); 
            if ( is_wp_error( $token ) ) 
                return $token; 
            $headers['Authorization']='Bearer '.$token; 
        }
        return $this->decode( 
            wp_remote_post( self::API_ENDPOINT, 
                array( 
                    'timeout'=>20,
                    'headers'=>$headers,
                    'body'=>wp_json_encode( 
                        array( 
                            'query'=>$query,
                            'variables'=>(object)$variables 
                        ) 
                    ) 
                ) 
            ) 
        );
    }
    /**
     * Get the access token for the FontAwesome API.
     *
     * @return string|WP_Error The access token or WP_Error on failure.
     * @since 1.0.0
     */
    private function access_token() {

        $cached=get_transient( self::TOKEN_TRANSIENT ); 
        if ( is_string($cached) && ''!==$cached ) 
            return $cached;
        $api_token=Settings::get_api_token();
        if ( ''===$api_token ) 
            return new WP_Error( 'fontawesome_missing_api_token', __( 'A Font Awesome API token is required for Kit-specific metadata.','modpress' ) );
        $response=wp_remote_post( self::TOKEN_ENDPOINT, 
            array( 
                'timeout'=>20,
                'headers'=>array( 
                    'Authorization'=>'Bearer '.$api_token,
                    'Accept'=>'application/json' 
                ) 
            ) 
        );
        if ( is_wp_error($response) ) return $response;

        $body=json_decode( 
            wp_remote_retrieve_body($response), 
            true
        ); 
        $status=wp_remote_retrieve_response_code($response);
        if ( $status<200 || $status>=300 || empty($body['access_token']) ) 
            return new WP_Error( 'fontawesome_token_error', __( 'Font Awesome could not issue an access token.','modpress' ), array('status'=>$status));
        set_transient( 
            self::TOKEN_TRANSIENT, 
            (string)$body['access_token'], 
            max(
                60,
                absint($body['expires_in']??3600)-60
            ) 
        );
        return (string)$body['access_token'];
    }
    /**
     * Decode the API response.
     *
     * @param WP_HTTP_Response|WP_Error $response The API response.
     * @return array|WP_Error The decoded response data or a WP_Error on failure.
     * @since 1.0.0
     */
    private function decode( $response ) {

        if ( is_wp_error($response) ) return $response;

        $status=wp_remote_retrieve_response_code($response); 

        $body=json_decode( wp_remote_retrieve_body($response), true );

        if ( $status<200 || $status>=300 ) return new WP_Error( 'fontawesome_api_http_error', __( 'Font Awesome returned an unsuccessful response.','modpress' ), array( 'status'=>$status ) );

        if ( !is_array($body) ) return new WP_Error( 'fontawesome_api_invalid_json', __( 'Font Awesome returned invalid JSON.','modpress' ) );

        if ( !empty($body['errors']) ) return new WP_Error( 'fontawesome_api_graphql_error', __( 'Font Awesome could not complete the metadata query.','modpress' ), array( 'errors'=>$body['errors'] ) );

        return is_array($body['data']??null) ? $body['data'] : array();
    }
}

<?php

class Router
{
    /**
     * urls
     * 
     * An array of URLs to match against and an action to perform if the match is successful
     *
     * @var array
     */
    private array $urls = [];

    /**
     * get
     * 
     * A function that registers a given URL to a given GET request
     *
     * @param string $url The URL that is being registered
     * @param string|callable $action The action that should be performed when matched with
     * @return void
     */
    public function get(string $url, string|callable $action, bool $ui): void
    {
        $this->urls['GET'][$url] = [
            'action' => $action,
            'ui' => $ui
        ];
    }

    /**
     * get
     * 
     * A function that registers a given URL to a given POST request
     *
     * @param string $url The URL that is being registered
     * @param string|callable $action The action that should be performed when matched with
     * @return void
     */
    public function post(string $url, string|callable $action, bool $ui): void
    {
        $this->urls['POST'][$url] = [
            'action' => $action,
            'ui' => $ui
        ];
    }

    /**
     * get
     * 
     * A function that registers a given URL to a given PUT request
     *
     * @param string $url The URL that is being registered
     * @param string|callable $action The action that should be performed when matched with
     * @return void
     */
    public function put(string $url, string|callable $action, bool $ui): void
    {
        $this->urls['PUT'][$url] = [
            'action' => $action,
            'ui' => $ui
        ];
    }

    /**
     * delete
     * 
     * A function that registers a given URL to a given DELETE request
     *
     * @param string $url The URL that is being registered
     * @param string|callable $action The action that should be performed when matched with
     * @return void
     */
    public function delete(string $url, string|callable $action, bool $ui): void
    {
        $this->urls['DELETE'][$url] = [
            'action' => $action,
            'ui' => $ui
        ];
    }

    /**
     * dispatch
     * 
     * This function matches the current URL against the set routes and dispatches if a route can be found
     *
     * @return void
     */
    public function dispatch(): void
    {
        [$action, $params, $ui] = $this->getAction();

        if (is_string($action)) {
            require $action;
        }
        //action is a callable (i.e. a function to call)
        elseif (is_callable($action)) {
            $action(...$params);
        }
        //we could not find a valid route to use
        //in the future, this should be a 404 page
        else {
            throw new Exception(
                'Failed to find a valid type for action'
            );
        }
    }

    public function isUI(): bool
    {
        [$action, $params, $ui] = $this->getAction();
        return $ui;
    }

    private function getAction(): array
    {
        $request = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $method = $_SERVER['REQUEST_METHOD'];
        $request = rtrim($request, '/') ?: '/';

        //iterate through each URL
        foreach ($this->urls[$method] as $url => $routeData) {

            $action = $routeData['action'];
            $ui = $routeData['ui'];

            $pattern = preg_quote($url, '#');

            $pattern = preg_replace(
                '/\\\\\{[^}]+\\\\\}/',
                '([^/]+)',
                $pattern
            );

            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $request, $matches)) {

                array_shift($matches);

                // URL-decode route parameters
                $matches = array_map('rawurldecode', $matches);

                //action is a string (i.e. another file to load)
                if (is_string($action)) {
                    return [$action, $matches, $ui];
                }
                //action is a callable (i.e. a function to call)
                elseif (is_callable($action)) {
                    return [$action, $matches, $ui];
                }
                //we could not find a valid route to use
                //in the future, this should be a 404 page
                else {
                    throw new Exception(
                        'Failed to find a valid type for action'
                    );
                }
            }
        }

        return [
            function () {
                echo 'Error: 404 Not Found';
            },
            [],
            false
        ];
    }
}

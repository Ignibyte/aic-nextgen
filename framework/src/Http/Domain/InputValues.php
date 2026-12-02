<?php

declare(strict_types=1);

namespace AIC\Http\Domain;

/**
 * What a request brought, as values (#387): its method and target, the route's
 * placeholders, the query string and the posted fields, each string by
 * name; an upload is passed as itself. A controller reads the request once into this and hands it
 * to its Forms and Services, which never see the request.
 */
final readonly class InputValues
{
    /**
     * @param string                $method The request's method, upper case.
     * @param string                $path   The request's path.
     * @param string                $search Its query string, without `?`; empty for none.
     * @param array<string, string> $route  The route's placeholders.
     * @param array<string, string> $query  The query string's text values.
     * @param array<string, string> $posted The posted form's text values.
     */
    public function __construct(
        public string $method,
        public string $path,
        private string $search,
        private array $route,
        private array $query,
        private array $posted,
    ) {
    }

    /**
     * @return string The path and query string the request was sent to: what a polling component asks for again.
     */
    public function target(): string
    {
        return $this->search === ''
            ? $this->path
            : $this->path . '?' . $this->search;
    }

    /**
     * @param string $name A route placeholder.
     *
     * @return string Its value; empty when the route has none.
     */
    public function route(string $name): string
    {
        return $this->route[$name] ?? '';
    }

    /**
     * @param string $name A query-string name.
     *
     * @return string Its value; empty when it is missing or not text.
     */
    public function query(string $name): string
    {
        return $this->query[$name] ?? '';
    }

    /**
     * @param string $name A posted field.
     *
     * @return string Its value; empty when it is missing or not text.
     */
    public function posted(string $name): string
    {
        return $this->posted[$name] ?? '';
    }
}

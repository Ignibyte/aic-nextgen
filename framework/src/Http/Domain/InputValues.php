<?php

declare(strict_types=1);

namespace AIC\Http\Domain;

/**
 * What a request brought, as values (#387): its method and target, the route's
 * placeholders, the query string and the posted fields, each string by
 * name, and each list a field sent as `name[]` (#399); an upload is passed
 * as itself. A controller reads the request once into this and hands it
 * to its Forms and Services, which never see the request.
 */
final readonly class InputValues
{
    /**
     * @param string                      $method      The request's method, upper case.
     * @param string                      $path        The request's path.
     * @param string                      $search      Its query string, without `?`; empty for none.
     * @param array<string, string>       $route       The route's placeholders.
     * @param array<string, string>       $query       The query string's text values.
     * @param array<string, string>       $posted      The posted form's text values.
     * @param array<string, list<string>> $queryLists  The query string's lists, each in the order sent.
     * @param array<string, list<string>> $postedLists The posted form's lists, each in the order sent.
     */
    public function __construct(
        public string $method,
        public string $path,
        private string $search,
        private array $route,
        private array $query,
        private array $posted,
        private array $queryLists = [],
        private array $postedLists = [],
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

    /**
     * @param string $name A query-string list, sent as `name[]`.
     *
     * @return list<string> Its text values in the order sent; empty when it is missing or not a list.
     */
    public function queryList(string $name): array
    {
        return $this->queryLists[$name] ?? [];
    }

    /**
     * @param string $name A posted list, sent as `name[]`, such as a bulk edit's checked rows.
     *
     * @return list<string> Its text values in the order sent; empty when it is missing or not a list.
     */
    public function postedList(string $name): array
    {
        return $this->postedLists[$name] ?? [];
    }
}

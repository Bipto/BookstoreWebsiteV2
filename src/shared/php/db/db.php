<?php

enum QueryType
{
    case SELECT;
    case INSERT;
    case DELETE;
    case UPDATE;
}

enum SortOrder
{
    case ASCENDING;
    case DESCENDING;
}

function sortOrderToString(SortOrder $order): string
{
    switch ($order) {
        case SortOrder::ASCENDING:
            return "ASC";
        case SortOrder::DESCENDING:
            return "DESC";
        default:
            throw new Exception("Invalid sort order");
    }
}

enum NullOrder
{
    case FIRST;
    case LAST;
}

class OrderDescription
{
    public function __construct(public string $columnName, public SortOrder $sortOrder) {}
}

class CompiledQuery
{
    public function __construct(private string $sql, private array $bindings) {}

    public function getSQL(): string
    {
        return $this->sql;
    }

    public function getBindings(): array
    {
        return $this->bindings;
    }
}

abstract class QueryCompiler
{
    public function compile(QueryBuilder $queryBuilder): CompiledQuery
    {
        $parameterCount = 0;
        return $this->compileImpl($queryBuilder, $parameterCount);
    }

    protected function createBindingParameterName(int &$parameterCounter): string
    {
        return ':p' . $parameterCounter++;
    }

    protected function compileImpl(QueryBuilder $queryBuilder, int &$parameterCounter): CompiledQuery
    {
        $sqlOutput = '';
        $paramBindings = [];

        $sqlOutput .= $this->buildOperationString($queryBuilder, $paramBindings, $parameterCounter);
        $sqlOutput .= $this->buildJoinString($queryBuilder);
        $sqlOutput .= $this->buildWhereString($queryBuilder, $paramBindings, $parameterCounter);
        $sqlOutput .= $this->buildGroupByString($queryBuilder);
        $sqlOutput .= $this->buildOrderByString($queryBuilder);
        $sqlOutput .= $this->buildOffsetLimitString($queryBuilder);

        return new CompiledQuery($sqlOutput, $paramBindings);
    }

    protected function buildSelectQuery(array $selects, string $table, ?string $alias, array &$params, int &$parameterCounter): string
    {
        $sqlOutput = 'SELECT ';
        $selectCount = count($selects);

        if ($selectCount === 0) {
            $sqlOutput .= " *";
        } else {
            for ($index = 0; $index < $selectCount; $index++) {
                $select = $selects[$index];

                $sqlOutput .= $this->resolveSqlExpression($select, $params, $parameterCounter, false);

                if ($selectCount > 1 && $index < $selectCount - 1) {
                    $sqlOutput .= ', ';
                }
            }
        }

        $sqlOutput .= " FROM {$table}";

        if ($alias !== null) {
            $sqlOutput .= " AS {$alias}";
        }

        return $sqlOutput;
    }

    protected function resolveSqlExpression(SqlSelector|QueryBuilder $expression, array &$params, int &$parameterCounter, bool $requiresBrackets)
    {
        $sqlOutput = "";

        if ($requiresBrackets) {
            $sqlOutput .= "(";
        }

        if ($expression instanceof QueryBuilder) {
            $compiledQuery = $this->compileImpl($expression, $parameterCounter);

            foreach ($compiledQuery->getBindings() as $binding) {
                $params[] = $binding;
            }

            $sqlOutput .= $compiledQuery->getSQL();
        } else if ($expression instanceof Constant) {
            $sqlOutput .= $this->resolveConstant($expression, $params, $parameterCounter);
        } else if ($expression instanceof ColumnName) {
            $sqlOutput .= $this->resolveColumnName($expression);
        } else if ($expression instanceof ColumnCount) {
            $sqlOutput .= $this->resolveColumnCount($expression);
        } else if ($expression instanceof JsonAgg) {
            $sqlOutput .= $this->resolveJsonAgg($expression);
        } else if ($expression instanceof JsonBuildObject) {
            $sqlOutput .= $this->resolveJsonBuildObject($expression);
        } else if ($expression instanceof DistinctJsonBuildObject) {
        } else if ($expression instanceof Coalesce) {
            $sqlOutput .= "COALESCE(";

            for ($i = 0; $i < count($expression->values); $i++) {
                $value = $expression->values[$i];

                $sqlOutput .= $this->resolveSqlExpression($value, $params, $parameterCounter, true);

                if ($i < count($expression->values) - 1) {
                    $sqlOutput .= ", ";
                }
            }

            $sqlOutput .= ") AS {$expression->alias}";
        } else if ($expression instanceof JsonArray) {
            $sqlOutput .= $this->resolveJsonArray($expression);
        } else {
            throw new Exception("Failed to find a valid select type");
        }

        if ($requiresBrackets) {
            $sqlOutput .= ")";
        }

        return $sqlOutput;
    }

    protected function buildInsertQuery(array $inserts, string $table, array &$params, int &$parameterCounter): string
    {
        $keysSQL = '';
        $valuesSQL = '';
        $valueCount = count($inserts);

        for ($index = 0; $index < $valueCount; $index++) {
            $insert = $inserts[$index];
            $bindingName = $this->createBindingParameterName($parameterCounter);

            $keysSQL .= $insert['key'];
            $valuesSQL .= $bindingName;
            $params[$bindingName] = $insert['value'];

            if ($valueCount > 1 && $index < $valueCount - 1) {
                $keysSQL .= ", ";
                $valuesSQL .= ", ";
            }
        }

        $sqlOutput = "INSERT INTO {$table} ({$keysSQL}) VALUES ({$valuesSQL})";
        return $sqlOutput;
    }

    protected function buildUpdateQiery(array $updates, string $table, array &$params, int &$parameterCounter): string
    {
        $updateSQL = '';

        $valueCount = count($updates);

        for ($index = 0; $index < $valueCount; $index++) {
            $insert = $updates[$index];
            $bindingName = $this->createBindingParameterName($parameterCounter);

            $updateSQL .= "{$insert['key']} = {$bindingName}";
            $params[$bindingName] = $insert['value'];

            if ($valueCount > 1 && $index < $valueCount - 1) {
                $updateSQL .= ", ";
            }
        }

        $sqlOutput = "UPDATE {$table} SET {$updateSQL}";
        return $sqlOutput;
    }

    protected function buildDeleteQuery(string $table): string
    {
        return "DELETE FROM {$table}";
    }

    protected function buildOperationString(QueryBuilder $queryBuilder, array &$params, int &$parameterCounter): string
    {
        $sqlOutput = '';
        [$table, $alias] = $queryBuilder->getTable();

        switch ($queryBuilder->getQueryType()) {
            case QueryType::SELECT: {
                    $sqlOutput .= $this->buildSelectQuery($queryBuilder->getSelects(), $table, $alias, $params, $parameterCounter);
                    break;
                }
            case QueryType::INSERT: {
                    $sqlOutput .= $this->buildInsertQuery($queryBuilder->getInserts(), $table, $params, $parameterCounter);
                    break;
                }
            case QueryType::UPDATE: {
                    $sqlOutput .= $this->buildUpdateQiery($queryBuilder->getUpdates(), $table, $params, $parameterCounter);
                    break;
                }
            case QueryType::DELETE: {
                    $sqlOutput = $this->buildDeleteQuery($table);
                    break;
                }
            default:
                throw new Exception("Invalid query type");
        }

        return $sqlOutput;
    }

    protected function buildWhereString(QueryBuilder $queryBuilder, array &$params, int &$parameterCounter): string
    {
        $sqlOutput = '';

        $whereGroups = $queryBuilder->getWheres();

        if (count($whereGroups) > 0) {
            $sqlOutput .= ' WHERE ';

            foreach ($whereGroups as $whereGroup) {
                $wheres = $whereGroup->getWheres();
                $whereCount = count($wheres);

                for ($whereIndex = 0; $whereIndex < $whereCount; $whereIndex++) {
                    $where = $wheres[$whereIndex];
                    $expression =  $where['expression'];

                    if ($expression instanceof WhereEqual) {
                        $sqlOutput .= $this->resolveWhereEqual($expression, $params, $parameterCounter);
                    } else if ($expression instanceof WhereLike) {
                        $sqlOutput .= $this->resolveWhereLike($expression, $params, $parameterCounter);
                    } else if ($expression instanceof WhereILike) {
                        $sqlOutput .= $this->resolveWhereILike($expression, $params, $parameterCounter);
                    } else if ($expression instanceof WhereIn) {
                        $sqlOutput .= $this->resolveWhereIn($expression, $params, $parameterCounter);
                    } else if ($expression instanceof WhereExists) {
                        $sqlOutput .= $this->resolveWhereExists($expression, $params, $parameterCounter);
                    } else {
                        throw new Exception("Invalid where clause");
                    }

                    if ($whereIndex < $whereCount - 1) {
                        $nextWhere = $wheres[$whereIndex + 1];
                        $join =  $nextWhere['join'];
                        $sqlOutput .= " {$join} ";
                    }
                }
            }
        }

        return $sqlOutput;
    }

    protected function buildJoinString(QueryBuilder $queryBuilder): string
    {
        $joins = $queryBuilder->getJoins();

        if (count($joins) === 0)
            return '';

        $sql = '';
        foreach ($joins as $join) {
            $sql .= " {$join['type']} JOIN {$join['table']}";

            if ($join['alias'] !== null) {
                $sql .= " AS {$join['alias']}";
            }

            $sql .= " ON {$join['column1']} = {$join['column2']}";
        }

        return $sql;
    }

    protected function buildOffsetLimitString(QueryBuilder $queryBuilder): string
    {
        $limit = $queryBuilder->getLimit();
        $offset = $queryBuilder->getOffset();

        $sql = '';

        if ($limit != null) {
            $sql .= " LIMIT {$limit}";
        }

        if ($offset != null) {
            $sql .= " OFFSET {$offset}";
        }

        return $sql;
    }

    protected function buildGroupByString(QueryBuilder $queryBuilder): string
    {
        $groupBys = $queryBuilder->getGroupBys();

        if (count($groupBys) === 0) {
            return '';
        }

        return ' GROUP BY '
            . implode(', ', $groupBys);
    }

    protected function buildOrderByString(QueryBuilder $queryBuilder): string
    {
        $orderBys = $queryBuilder->getOrderBys();

        if (count($orderBys) === 0) {
            return '';
        }

        $output = " ORDER BY ";

        $first = true;
        foreach ($orderBys as $orderBy) {
            $sortString = sortOrderToString($orderBy->sortOrder);
            $output .= "{$orderBy->columnName} {$sortString}";

            if (!$first) {
                $output .= ", ";
            }
        }

        return $output;
    }

    protected function resolveColumnName(ColumnName $column): string
    {
        $sqlOutput = $column->columnName;

        if ($column->alias) {
            $sqlOutput .= " AS {$column->alias}";
        }

        return $sqlOutput;
    }

    protected function resolveColumnCount(ColumnCount $count): string
    {
        $sqlOutput = "COUNT({$count->columnName})";

        if ($count->alias) {
            $sqlOutput .= " AS {$count->alias}";
        }

        return $sqlOutput;
    }

    protected function resolveConstant(Constant $constant, array &$params, int &$parameterCounter): string
    {
        $generatedParamName = $this->createBindingParameterName($parameterCounter);
        $params[$generatedParamName] = $constant->value;
        return "{$generatedParamName}";
    }

    abstract protected function resolveJsonBuildObject(JsonBuildObject $jsonBuildObject): string;
    abstract protected function resolveDistinctJsonBuildObject(DistinctJsonBuildObject $jsonBuildObject): string;
    abstract protected function resolveJsonAgg(JsonAgg $jsonAgg): string;
    abstract protected function resolveJsonArray(JsonArray $jsonArray): string;

    abstract protected function resolveWhereEqual(WhereEqual $where, array &$params, int &$parameterCounter): string;
    abstract protected function resolveWhereLike(WhereLike $where, array &$params, int &$parameterCounter): string;
    abstract protected function resolveWhereILike(WhereILike $where, array &$params, int &$parameterCounter): string;
    abstract protected function resolveWhereIn(WhereIn $where, array &$params, int &$parameterCounter): string;
    abstract protected function resolveWhereExists(WhereExists $where, array &$params, int &$parameterCounter): string;
}

class SqlSelector {}

class ColumnName extends SqlSelector
{
    public function __construct(public readonly string $columnName, public readonly ?string $alias = null) {}
}

class ColumnCount extends SqlSelector
{
    public function __construct(public readonly string $columnName, public readonly ?string $alias = null) {}
}

class Constant extends SqlSelector
{
    public function __construct(public readonly mixed $value) {}
}

class JsonBuildObject extends SqlSelector
{
    public function __construct(public readonly array $columns) {}
}

class DistinctJsonBuildObject extends SqlSelector
{
    public function __construct(public readonly array $columns) {}
}

class JsonAgg extends SqlSelector
{
    public function __construct(
        public readonly SqlSelector $expression,
        public ?array $orderBy = null,
        public SortOrder $sortOrder = SortOrder::ASCENDING,
        public NullOrder $nullOrder = NullOrder::FIRST
    ) {}
}

class JsonObject extends SqlSelector {}

class JsonArray extends SqlSelector {}

class Coalesce extends SqlSelector
{
    public function __construct(public string $alias, public array $values) {}
}

class SqlWhereClause {}

class WhereEqual extends SqlWhereClause
{
    public function __construct(public string $column, public SqlSelector $expression) {}
}

class WhereLike extends SqlWhereClause
{
    public function __construct(public string $columnName, public SqlSelector $expression) {}
}

class WhereILike extends SqlWhereClause
{
    public function __construct(public string $columnName, public SqlSelector $expression) {}
}

class WhereIn extends SqlWhereClause
{
    public function __construct(public string $columnName, public ColumnName|array $expression) {}
}

class WhereExists extends SqlWhereClause
{
    public function __construct(public QueryBuilder $query) {}
}

class WhereGroup
{
    private array $wheres;

    public function __construct(
        SqlWhereClause|WhereGroup $where
    ) {
        $this->addWhere($where, 'AND');
    }

    public function or(SqlWhereClause $where): self
    {
        $this->addWhere($where, 'OR');
        return $this;
    }

    public function and(SqlWhereClause $where): self
    {
        $this->addWhere($where, 'AND');
        return $this;
    }

    public function getWheres(): array
    {
        return $this->wheres;
    }

    private function addWhere(SqlWhereClause|WhereGroup $where, string $join): self
    {
        $this->wheres[] = [
            'expression' => $where,
            'join' => 'AND'
        ];

        return $this;
    }
}

class QueryBuilder
{
    private ?QueryType $queryType = null;

    private array $selects = [];
    private array $inserts = [];
    private array $updates = [];
    private array $wheres = [];
    private array $groupBys = [];
    private array $orderBys = [];
    private array $joins = [];
    private ?int $offset = null;
    private ?int $limit = null;

    private function __construct(private string $table, private ?string $alias) {}

    public static function table(string $table, ?string $alias = null): QueryBuilder
    {
        return new QueryBuilder($table, $alias);
    }

    public function select(SqlSelector ...$columns): self
    {
        $this->queryType = QueryType::SELECT;

        foreach ($columns as $column) {
            $this->selects[] = $column;
        }

        return $this;
    }

    public function insert(array $values): self
    {
        $this->queryType = QueryType::INSERT;

        $count = count($values);
        $keys = array_keys($values);
        $values = array_values($values);

        for ($i = 0; $i < $count; $i++) {

            //this allows us to still provide boolean values to the API without worrying about the internal implementation
            if (is_bool($values[$i])) {
                $this->inserts[] = [
                    'key' => $keys[$i],
                    'value' => $values[$i] ? 1 : 0
                ];
            } else {
                $this->inserts[] = [
                    'key' => $keys[$i],
                    'value' => $values[$i]
                ];
            }
        }

        return $this;
    }

    public function update(array $updates): self
    {
        $this->queryType = QueryType::UPDATE;

        $count = count($updates);
        $keys = array_keys($updates);
        $values = array_values($updates);

        for ($i = 0; $i < $count; $i++) {
            //this allows us to still provide boolean values to the API without worrying about the internal implementation
            if (is_bool($values[$i])) {
                $this->updates[] = [
                    'key' => $keys[$i],
                    'value' => $values[$i] ? 1 : 0
                ];
            } else {
                $this->updates[] = [
                    'key' => $keys[$i],
                    'value' => $values[$i]
                ];
            }
        }

        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = $offset;
        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limit = $limit;
        return $this;
    }

    public function delete(): self
    {
        $this->queryType = QueryType::DELETE;
        return $this;
    }

    public function where(WhereGroup ...$wheres): self
    {
        foreach ($wheres as $where) {
            $this->wheres[] = $where;
        }

        return $this;
    }

    public function groupBy(array $columns): self
    {
        if ($columns === []) {
            throw new InvalidArgumentException(
                'At least one GROUP BY column is required.'
            );
        }

        foreach ($columns as $column) {
            $this->groupBys[] = $column;
        }

        return $this;
    }

    public function orderBy(OrderDescription ...$orderBy): self
    {
        foreach ($orderBy as $order) {
            $this->orderBys[] = $order;
        }

        return $this;
    }

    private function recordJoin(string $joinType, string $table, string $column1, string $column2, ?string $alias): self
    {
        $join = [
            'type' => $joinType,
            'table' => $table,
            'column1' => $column1,
            'column2' => $column2,
        ];

        if (isset($alias)) {
            $join['alias'] = $alias;
        }

        $this->joins[] = $join;

        return $this;
    }

    public function leftJoin(string $table, string $column1, string $column2, ?string $alias): self
    {
        return $this->recordJoin('LEFT', $table, $column1, $column2, $alias);
    }

    public function rightJoin(string $table, string $column1, string $column2, ?string $alias): self
    {
        return $this->recordJoin('RIGHT', $table, $column1, $column2, $alias);
    }

    public function innerJoin(string $table, string $column1, string $column2, ?string $alias): self
    {
        return $this->recordJoin('INNER', $table, $column1, $column2, $alias);
    }

    public function getTable(): array
    {
        if (!$this->table)
            throw new Exception("No table has been selected");

        return [$this->table, $this->alias];
    }

    public function getQueryType(): QueryType
    {
        if (!$this->queryType)
            throw new Exception("No query type has been selected");

        return $this->queryType;
    }

    public function getSelects(): array
    {
        return $this->selects;
    }

    public function getInserts(): array
    {
        return $this->inserts;
    }

    public function getUpdates(): array
    {
        return $this->updates;
    }

    public function getWheres(): array
    {
        return $this->wheres;
    }

    public function getGroupBys(): array
    {
        return $this->groupBys;
    }

    public function getOrderBys(): array
    {
        return $this->orderBys;
    }

    public function getJoins(): array
    {
        return $this->joins;
    }

    public function getOffset(): ?int
    {
        return $this->offset;
    }

    public function getLimit(): ?int
    {
        return $this->limit;
    }
}

class RelationalDatabase
{
    private PDO $pdo;

    public function __construct(
        string $driver,
        string $host,
        string $port,
        string $db,
        string $user,
        string  $password,
        string $charset
    ) {

        $dsn = "$driver:host=$host;port=$port;dbname=$db";

        if ($driver === 'mysql') {
            $dsn .= ";charset=$charset";
        }

        $this->pdo = new PDO(
            $dsn,
            $user,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    }

    public function getPDO(): PDO
    {
        return $this->pdo;
    }

    private function executeImpl(QueryCompiler $compiler, QueryBuilder $query): PDOStatement
    {
        $compiledQuery = $compiler->compile($query);

        $stmt = $this->pdo->prepare($compiledQuery->getSQL());
        $stmt->execute($compiledQuery->getBindings());
        return $stmt;
    }

    public function execute(QueryCompiler $compiler, QueryBuilder $query): void
    {
        $this->executeImpl($compiler, $query);
    }

    public function executeAndReturnAll(QueryCompiler $compiler, QueryBuilder $query)
    {
        $stmt = $this->executeImpl($compiler, $query);
        return $stmt->fetchAll();
    }

    public function executeAndReturnOne(QueryCompiler $compiler, QueryBuilder $query)
    {
        $stmt = $this->executeImpl($compiler, $query);
        return $stmt->fetch();
    }
}

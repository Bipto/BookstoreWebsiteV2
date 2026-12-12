<?php

require_once '/var/www/shared/db/db.php';

class PostgresCompiler extends QueryCompiler
{
    protected function resolveJsonBuildObject(JsonBuildObject $jsonBuildObject): string
    {
        $sql = "json_build_object(";

        $columnCount = 0;
        foreach ($jsonBuildObject->columns as $columnName => $columnAlias) {
            $sql .= "'{$columnName}', {$columnAlias} ";

            if ($columnCount++ < count($jsonBuildObject->columns) - 1) {
                $sql .= ", ";
            }
        }

        $sql .= ")";

        return $sql;
    }

    protected function resolveDistinctJsonBuildObject(DistinctJsonBuildObject $jsonBuildObject): string
    {
        $sql = "DISTINCT jsonb_build_object(";

        $columnCount = 0;
        foreach ($jsonBuildObject->columns as $columnName => $columnAlias) {
            $sql .= "'{$columnName}', {$columnAlias} ";

            if ($columnCount++ < count($jsonBuildObject->columns) - 1) {
                $sql .= ", ";
            }
        }

        $sql .= ")";

        return $sql;
    }

    protected function resolveJsonAgg(JsonAgg $jsonAgg): string
    {
        $sql = "json_agg(";

        if ($jsonAgg->expression instanceof JsonBuildObject) {
            $sql .= $this->resolveJsonBuildObject($jsonAgg->expression);
        } else if ($jsonAgg->expression instanceof DistinctJsonBuildObject) {
            $sql .= $this->resolveDistinctJsonBuildObject($jsonAgg->expression);
        } else if (is_string($jsonAgg->expression)) {
            $sql .= $jsonAgg->expression;
        } else {
            throw new Exception("Failed to find a valid expression type");
        }

        $sql .= ")";
        return $sql;
    }

    protected function resolveJsonArray(JsonArray $jsonArray): string
    {
        return "'[]'::json";
    }

    protected function resolveWhereEqual(
        WhereEqual $where,
        array &$params,
        int &$parameterCounter
    ): string {
        $sqlSelector = $this->resolveSqlExpression($where->expression, $params, $parameterCounter, false);
        return "{$where->column} = $sqlSelector";
    }

    protected function resolveWhereLike(
        WhereLike $where,
        array &$params,
        int &$parameterCounter
    ): string {
        $sqlSelector = $this->resolveSqlExpression($where->expression, $params, $parameterCounter, false);
        return "{$where->columnName} LIKE $sqlSelector";
    }

    protected function resolveWhereILike(
        WhereILike $where,
        array &$params,
        int &$parameterCounter
    ): string {
        $sqlSelector = $this->resolveSqlExpression($where->expression, $params, $parameterCounter, false);
        return "{$where->columnName} ILIKE $sqlSelector";
    }

    protected function resolveWhereIn(
        WhereIn $where,
        array &$params,
        int &$parameterCounter
    ): string {
        if (is_array($where->expression)) {
            $placeholders = [];
            foreach ($where->expression as $value) {
                $generatedParamName = $this->createBindingParameterName($parameterCounter);
                $params[$generatedParamName] = $value;
                $placeholders[] = $generatedParamName;
            }
            $paramsArray = implode(', ', $placeholders);
            return "{$where->columnName} IN ({$paramsArray})";
        }

        $sqlSelector = $this->resolveSqlExpression($where->expression, $params, $parameterCounter, false);
        return "{$where->columnName} IN ({$sqlSelector})";
    }

    protected function resolveWhereExists(
        WhereExists $where,
        array &$params,
        int &$parameterCounter
    ): string {
        $compiledQuery = $this->compileImpl($where->query, $parameterCounter);


        foreach ($compiledQuery->getBindings() as $key => $value) {
            $params[$key] = $value;
        }
        return "EXISTS ({$compiledQuery->getSQL()})";
    }
}

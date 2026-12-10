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
}

<?php


namespace App\Helpers;


class QueryFilter
{
    /**
     * @param array $data
     * @param string $where_clause
     * @return string
     */
    public static function BuildWhereClause($data=[], $where_clause=""): string
    {
        if(is_array($data) && !empty($data) && count($data) > 0) {
            foreach ($data as $key=> $datum) {
                $where_clause = self::BakeWhere($datum, $where_clause);
            }
        } else {
            $where_clause = self::BakeWhere($data, $where_clause);
        }

        return $where_clause;
    }

    protected static function BakeWhere($data, $where_clause): string
    {
        $column = "";
        $value = "";
        $operand = "=";
        $gate = "AND";
        if (is_array($data) && !empty($data) && count($data) > 1) {
            switch(count($data)) {
                case 1:
                    break;
                case 2:
                    $column = $data[0];
                    $value = $data[1];
                    break;
                case 3:
                    $column = $data[0];
                    $operand = $data[1];
                    $value = $data[2];
                    break;
                case 4:
                    $gate = $data[0];
                    $column = $data[1];
                    $operand = $data[2];
                    $value = $data[3];
                    break;
                default:
                    return $where_clause;
            }
        }

        if(empty($where_clause) && !empty($data)) {
            $where_clause = " WHERE ";
            $gate = "";
        }

        if(is_string($data)){
            $where_clause .= "{$data} ";
        } elseif (is_array($data) && count($data) === 1) {
            $where_clause .= $data[0]." ";
        } else {
            if(!empty($data)) {
                if(self::ContainsWord(strtolower($operand), "in")
                    || self::ContainsWord(strtolower($operand), "is")
                    || self::ContainsWord(strtolower($operand), "not")
                    || self::ContainsWord(strtolower($operand), "between")
                ){
                    $where_clause .= " {$gate} {$column} $operand $value ";
                }
                else {
                    $where_clause .= " {$gate} {$column} $operand '$value' ";
                }
            }
        }

        return $where_clause;
    }

    private static function ContainsWord($str, $word): bool
    {
        return !!preg_match('#\\b' . preg_quote($word, '#') . '\\b#i', $str);
    }
}

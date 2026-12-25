#!/bin/sh
files=$(ls $@)
echo "$files"
php console migrate:status
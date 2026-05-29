# Database Manager

> **Note:** The Database Manager is **hidden by default** in Voyager for Laravel 11, 12, and 13 (`database.enabled` is `false` in `config/voyager.php`). Laravel removed Doctrine DBAL, which this tool depended on. Use [Laravel migrations](https://laravel.com/docs/migrations) to create and alter tables, then configure **BREAD** on those tables.

If you run a legacy stack with Doctrine DBAL installed, you may set `database.enabled` to `true` in `config/voyager.php` to show **Tools → Database** again. This is unsupported on Laravel 11+ without additional dependencies.

---

Voyager has database tools which allow you to Add/Edit/Delete or view current database tables. The other cool part of Voyager is that you can add BREAD or \(Browse, Read, Edit, Add, & Delete\) functionality to any of your tables.

![](../.gitbook/assets/database-manager.png)

Inside of your admin panel you can visit Tools-&gt;Database and you'll be able to view all your current tables in your database. You may also click on 'Create a New Table' to create a new table in your database. All newly created tables will use the charset defined in your [default database connection](https://laravel.com/docs/database#configuration).

![](../.gitbook/assets/database_new_table.png)

If you click the table name you can view the current schema. Additionally you can click on the View, Edit, or Delete buttons to perform that action for that table.

You may also choose to Add BREAD \(Browse, Read, Edit, Add, & Delete\) for any of your database tables. Once a table already has BREAD you may choose to edit the current BREAD or Delete the BREAD for that table.

Read on further about the BREAD builder in the next section.

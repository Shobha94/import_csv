SELECT c.customer_id, c.name, c.email, SUM(o.amount) AS total_spent FROM customers c JOIN orders o ON c.customer_id = o.customer_id WHERE o.order_date >= (SELECT MAX(order_date) FROM orders) - INTERVAL 1 YEAR GROUP BY c.customer_id, c.name, c.email ORDER BY total_spent DESC LIMIT 5;


<h2>Understand the topic</h2>
<p>Symbols can be written directly as Unicode characters or through numeric and named character references. The correct choice depends on encoding, readability, and available fonts. A symbol alone may be unclear to readers or assistive technology, so pair it with words when it communicates an action, quantity, or status. Technical notation may need more structure than a decorative symbol.</p>
<h2>Worked example</h2>
<pre><code>&lt;p&gt;Temperature: 28 &amp;deg;C&lt;/p&gt;
&lt;p&gt;Price: &amp;euro;12&lt;/p&gt;
&lt;p&gt;Approved: &amp;#10003; application accepted&lt;/p&gt;</code></pre>
<p>The degree, euro, and check symbols each have surrounding context. The status does not rely on a check mark alone.</p>
<h2>Practice</h2>
<p>Write a temperature of 30 degrees Celsius using a character reference.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;p&gt;30 &amp;deg;C&lt;/p&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not assume every font contains every Unicode character. Check the actual rendered text on your target devices.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>

<h2>Understand the topic</h2>
<p>The input type selects an appropriate control and may enable browser validation or a suitable mobile keyboard. Common types include text, email, password, search, url, tel, number, date, checkbox, radio, range, color, and file. Browser presentation varies. A tel input does not enforce a universal telephone format, and a password field hides characters without encrypting the connection.</p>
<h2>Worked example</h2>
<pre><code>&lt;p&gt;&lt;label for=&quot;contact-email&quot;&gt;Email&lt;/label&gt;&lt;br&gt;&lt;input id=&quot;contact-email&quot; type=&quot;email&quot; name=&quot;email&quot;&gt;&lt;/p&gt;
&lt;p&gt;&lt;label for=&quot;seats&quot;&gt;Seats&lt;/label&gt;&lt;br&gt;&lt;input id=&quot;seats&quot; type=&quot;number&quot; name=&quot;seats&quot; min=&quot;1&quot; max=&quot;6&quot; step=&quot;1&quot; value=&quot;1&quot;&gt;&lt;/p&gt;
&lt;p&gt;&lt;label for=&quot;day&quot;&gt;Preferred day&lt;/label&gt;&lt;br&gt;&lt;input id=&quot;day&quot; type=&quot;date&quot; name=&quot;day&quot;&gt;&lt;/p&gt;</code></pre>
<p>The number control restricts ordinary valid values to one through six in whole steps. Date display follows browser locale, while its submitted value uses a standardized format.</p>
<h2>Practice</h2>
<p>Choose an input type for a telephone number and explain why number is usually unsuitable.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;input type=&quot;tel&quot; name=&quot;phone&quot; autocomplete=&quot;tel&quot;&gt;
Phone numbers are identifiers, can start with zero, and may contain + or separators; they are not quantities for arithmetic.</code></pre></details>
<h2>Common mistake</h2>
<p>Do not use type=&quot;number&quot; for postal codes, payment card numbers, or identifiers merely because they contain digits.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>

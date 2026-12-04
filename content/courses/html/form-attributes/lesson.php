<h2>Understand the topic</h2>
<p>The form action chooses a destination, method chooses the submission method, and enctype controls encoding. GET places values in the URL and suits searches; POST sends values in a request body and suits many changes. Neither method provides encryption: HTTPS does. File uploads use multipart/form-data. autocomplete helps the browser fill appropriate values.</p>
<h2>Worked example</h2>
<pre><code>&lt;form action=&quot;/search&quot; method=&quot;get&quot;&gt;
  &lt;label for=&quot;query&quot;&gt;Search courses&lt;/label&gt;
  &lt;input id=&quot;query&quot; name=&quot;q&quot; type=&quot;search&quot;&gt;
  &lt;button type=&quot;submit&quot;&gt;Search&lt;/button&gt;
&lt;/form&gt;</code></pre>
<p>Submitting HTML produces a URL containing q=HTML. This is a source example: /search must be implemented by your server before using it as a working endpoint.</p>
<h2>Practice</h2>
<p>Write the opening form tag for a POST upload to /uploads.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;form action=&quot;/uploads&quot; method=&quot;post&quot; enctype=&quot;multipart/form-data&quot;&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not place secrets in GET parameters. They can appear in history and logs. POST still requires HTTPS and server validation.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>

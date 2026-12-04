<h2>Understand the topic</h2>
<p>Use this knowledge check after the tutorial and forms sections. Choose one answer for each question, then check your score. The result is calculated locally and is not stored as a completion record. If you miss a question, return to the relevant lesson and explain the rule in your own words before trying again.</p>
<h2>Worked example</h2>
<pre><code>&lt;form id=&quot;quiz&quot;&gt;
&lt;fieldset&gt;&lt;legend&gt;1. Which element holds the visible document content?&lt;/legend&gt;&lt;label&gt;&lt;input type=&quot;radio&quot; name=&quot;q1&quot; value=&quot;0&quot; required&gt; head&lt;/label&gt;&lt;label&gt;&lt;input type=&quot;radio&quot; name=&quot;q1&quot; value=&quot;1&quot;&gt; body&lt;/label&gt;&lt;/fieldset&gt;
&lt;fieldset&gt;&lt;legend&gt;2. Which attribute names a submitted form value?&lt;/legend&gt;&lt;label&gt;&lt;input type=&quot;radio&quot; name=&quot;q2&quot; value=&quot;1&quot; required&gt; name&lt;/label&gt;&lt;label&gt;&lt;input type=&quot;radio&quot; name=&quot;q2&quot; value=&quot;0&quot;&gt; id&lt;/label&gt;&lt;/fieldset&gt;
&lt;fieldset&gt;&lt;legend&gt;3. What should a decorative image usually have?&lt;/legend&gt;&lt;label&gt;&lt;input type=&quot;radio&quot; name=&quot;q3&quot; value=&quot;0&quot; required&gt; No alt attribute&lt;/label&gt;&lt;label&gt;&lt;input type=&quot;radio&quot; name=&quot;q3&quot; value=&quot;1&quot;&gt; alt=&quot;&quot;&lt;/label&gt;&lt;/fieldset&gt;
&lt;fieldset&gt;&lt;legend&gt;4. Which element describes a table header?&lt;/legend&gt;&lt;label&gt;&lt;input type=&quot;radio&quot; name=&quot;q4&quot; value=&quot;1&quot; required&gt; th&lt;/label&gt;&lt;label&gt;&lt;input type=&quot;radio&quot; name=&quot;q4&quot; value=&quot;0&quot;&gt; td&lt;/label&gt;&lt;/fieldset&gt;
&lt;fieldset&gt;&lt;legend&gt;5. Does required replace server validation?&lt;/legend&gt;&lt;label&gt;&lt;input type=&quot;radio&quot; name=&quot;q5&quot; value=&quot;0&quot; required&gt; Yes&lt;/label&gt;&lt;label&gt;&lt;input type=&quot;radio&quot; name=&quot;q5&quot; value=&quot;1&quot;&gt; No&lt;/label&gt;&lt;/fieldset&gt;
&lt;fieldset&gt;&lt;legend&gt;6. Which button type avoids form submission?&lt;/legend&gt;&lt;label&gt;&lt;input type=&quot;radio&quot; name=&quot;q6&quot; value=&quot;1&quot; required&gt; button&lt;/label&gt;&lt;label&gt;&lt;input type=&quot;radio&quot; name=&quot;q6&quot; value=&quot;0&quot;&gt; submit&lt;/label&gt;&lt;/fieldset&gt;
&lt;fieldset&gt;&lt;legend&gt;7. What makes an id useful as a fragment destination?&lt;/legend&gt;&lt;label&gt;&lt;input type=&quot;radio&quot; name=&quot;q7&quot; value=&quot;1&quot; required&gt; It is unique in the document&lt;/label&gt;&lt;label&gt;&lt;input type=&quot;radio&quot; name=&quot;q7&quot; value=&quot;0&quot;&gt; It is repeated on every section&lt;/label&gt;&lt;/fieldset&gt;
&lt;fieldset&gt;&lt;legend&gt;8. Which is a valid displayed less-than character reference?&lt;/legend&gt;&lt;label&gt;&lt;input type=&quot;radio&quot; name=&quot;q8&quot; value=&quot;1&quot; required&gt; &amp;amp;lt;&lt;/label&gt;&lt;label&gt;&lt;input type=&quot;radio&quot; name=&quot;q8&quot; value=&quot;0&quot;&gt; #less&lt;/label&gt;&lt;/fieldset&gt;
&lt;button type=&quot;submit&quot;&gt;Check answers&lt;/button&gt;&lt;button type=&quot;reset&quot;&gt;Reset&lt;/button&gt;
&lt;/form&gt;&lt;p id=&quot;score&quot; role=&quot;status&quot;&gt;&lt;/p&gt;
&lt;script&gt;
const quiz = document.querySelector(&quot;#quiz&quot;), score = document.querySelector(&quot;#score&quot;);
quiz.addEventListener(&quot;submit&quot;, e =&gt; { e.preventDefault(); const points = [...new FormData(quiz).values()].reduce((sum, value) =&gt; sum + Number(value), 0); score.textContent = points + &quot; / 8 correct. Review: body, name, empty alt for decoration, th, server validation, type=button, unique IDs, and &amp;lt;.&quot;; });
quiz.addEventListener(&quot;reset&quot;, () =&gt; { score.textContent = &quot;&quot;; });
&lt;/script&gt;</code></pre>
<p>The browser requires an answer in each group. The score counts correct choices; the explanation identifies the underlying concepts rather than awarding a credential.</p>
<h2>Practice</h2>
<p>Take the quiz, then explain why an id and a name serve different purposes.</p>
<details><summary>Show a suggested answer</summary><pre><code>id identifies an element in the DOM and can connect a label or fragment. name identifies a value in form submission data.</code></pre></details>
<h2>Common mistake</h2>
<p>Do not treat a perfect score on a small quiz as proof that a real project is accessible or secure. Test practical work too.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
